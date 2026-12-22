# How this app was made

An agent wrote this app from the prompt below: Claude Opus 5.6, in Claude Code, on 22 December 2026. Copy the prompt to your own agent, change what you like, and let it build and deploy your version.

## Prompt

```text
Build a guestbook with Laravel, ready to deploy on SmallRun. First read https://www.smallrun.app/AGENTS.md and follow its rules.

- The home page shows the messages, newest first, 20 on a page. Anyone can read them.
- A signed-in person can write a message of at most 500 characters, and delete their own messages. A person can write at most 5 messages in an hour.
- The person whose user id is in the ADMIN_USER_ID environment variable can delete any message. The app works when that variable is not set.
- A visitor who has not signed in sees a sign-in link in place of the form.
- Do not use Laravel's own users or login. Keep the data in SQLite. Use Blade and plain CSS, with no front-end build and no CDN. Make it look clean on a phone and in dark mode.
- Nobody can run a command on the server, and there is no secret to enter: on its first start the app makes its own APP_KEY, its database and its tables, and it keeps them through a new deploy. Later migrations run by themselves too.
- Keep Laravel's CSRF protection on, and check every input and every permission on the server.
- Add a health check at /healthz and tests.
- Leave out the parts of Laravel's starter project that the app does not use.
- Write a short README.md: what the app does, how to run it and its tests locally, and how to try it as a signed-in person.

The app runs on PHP 8.4 behind nginx and PHP-FPM. Keep the code small and easy to read. Run the tests before you finish. Do not deploy it.
```

## What was added to the prompt

The agent was also told to work in an empty folder, to write in English, to do no more than the prompt says, and to leave no build output behind. It was told to test on PHP 8.4, that only the Composer packages are installed before the app starts, and that the first requests may arrive at the same time.

Not written by the agent: this file, `LICENSE`, `AGENTS.md` (a copy of https://www.smallrun.app/AGENTS.md), and in `README.md` the button and the section "Deploy your own copy". The code is as the agent left it.
