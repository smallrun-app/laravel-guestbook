# Guestbook

[![Deploy to SmallRun](https://www.smallrun.app/deploy-button.svg)](https://console.smallrun.app/deploy?repo=https://github.com/smallrun-app/laravel-guestbook)

A small guestbook made with Laravel and SQLite, ready to deploy on
[SmallRun](https://www.smallrun.app).

- Anyone can read the messages, newest first, 20 on a page.
- A signed-in person can write a message of at most 500 characters, at most 5
  in an hour, and delete their own messages.
- The person whose user id is in the `ADMIN_USER_ID` environment variable can
  delete any message. It is optional. A signed-in person sees their user id at
  the bottom of the page.

SmallRun signs people in and sends who they are in the `X-SmallRun-User-*`
request headers, so the app has no login of its own.

There is nothing to set up. On the first request the app makes its key
(`storage/app/app.key`), its database (`database/database.sqlite`) and its
tables. After a deploy, the first request runs the new migrations.

## Deploy your own copy

Click the button at the top, or tell your agent:

> Clone https://github.com/smallrun-app/laravel-guestbook and deploy it to SmallRun. Follow https://www.smallrun.app/AGENTS.md.

- The copy runs in your own SmallRun account and uses your free trial or one of your app slots.
- A new app is public: anyone can open it. To let in only the people you invite, make it private in the console or with `smallrun visibility private`.
- An agent wrote this app from one prompt: see [PROMPT.md](PROMPT.md).

## Run it locally

You need PHP 8.4 or later with the SQLite extension, and Composer.

```sh
composer install
php artisan serve
```

Open http://127.0.0.1:8000. In a browser you are a visitor who has not signed
in: the sign-in link works only on SmallRun.

## Run the tests

```sh
composer test
```

## Try it as a signed-in person

Locally, send the headers yourself. Every form needs the CSRF token of the
session, which is in the page:

```sh
APP=http://127.0.0.1:8000
ANN=(-b cookies.txt -c cookies.txt -H "X-SmallRun-User-Id: ann" -H "X-SmallRun-User-Name: Ann")
TOKEN=$(curl -s "${ANN[@]}" $APP | sed -n 's/.*name="_token" value="\([^"]*\)".*/\1/p' | head -1)

# Write a message and see the page.
curl -L "${ANN[@]}" $APP/messages -d _token=$TOKEN --data-urlencode "body=Hello from Ann"

# Delete message 1.
curl -L "${ANN[@]}" $APP/messages/1 -d _token=$TOKEN -d _method=delete
```

To try the admin, start the app with `ADMIN_USER_ID=ann php artisan serve`.

On SmallRun these headers cannot be faked: SmallRun removes the ones a client
sends.
