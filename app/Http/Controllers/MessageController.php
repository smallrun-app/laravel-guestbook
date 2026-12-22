<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Visitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MessageController
{
    private const PER_PAGE = 20;

    private const MAX_LENGTH = 500;

    private const MAX_PER_HOUR = 5;

    public function index(Request $request): View
    {
        return view('guestbook', [
            'messages' => Message::orderByDesc('id')->simplePaginate(self::PER_PAGE),
            'visitor' => Visitor::from($request),
            'maxLength' => self::MAX_LENGTH,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $visitor = Visitor::from($request);
        abort_if($visitor === null, 403, 'Sign in to write a message.');

        // A browser sends a line break as two characters. Count it as one.
        $request->merge(['body' => str_replace("\r\n", "\n", $request->input('body') ?? '')]);

        $input = $request->validate(
            ['body' => ['required', 'string', 'max:'.self::MAX_LENGTH]],
            attributes: ['body' => 'message'],
        );

        DB::transaction(function () use ($visitor, $input) {
            $this->countPost($visitor);

            Message::create([
                'user_id' => $visitor->id,
                'user_name' => $visitor->name,
                'body' => $input['body'],
            ]);
        });

        return redirect('/')->with('status', 'Your message is in the guestbook.');
    }

    public function destroy(Request $request, Message $message): RedirectResponse
    {
        abort_unless($message->canBeDeletedBy(Visitor::from($request)), 403, 'You cannot delete this message.');

        $message->delete();

        return redirect('/')->with('status', 'The message is deleted.');
    }

    /** Posts are counted apart from the messages, so deleting one does not allow one more. */
    private function countPost(Visitor $visitor): void
    {
        DB::table('recent_posts')->where('created_at', '<=', now()->subHour())->delete();

        if (DB::table('recent_posts')->where('user_id', $visitor->id)->count() >= self::MAX_PER_HOUR) {
            throw ValidationException::withMessages([
                'body' => 'You can write at most '.self::MAX_PER_HOUR.' messages in an hour. Try again later.',
            ]);
        }

        DB::table('recent_posts')->insert(['user_id' => $visitor->id, 'created_at' => now()]);
    }
}
