# The running site, for agents

Checked on 2026-12-28 on a DDEV installation with demo content.

## Roles

Demo users have no password you need. Use `ddev drush user:login --name=NAME`.

| Role | Demo user | Can |
|---|---|---|
| Authenticated, a normal employee | `emma.smith` | Read. `/node/add/article` and `/admin/content` return 403 |
| `content_editor` | `emma.johansson` | Create news and open `/admin/content`. `/admin/modules` returns 403 |
| Administrator | `admin` | Everything. Do not use it to prove access |

Anonymous visitors see nothing: `/` redirects to `/user/login`.

## Key pages

| Path | Healthy |
|---|---|
| `/news-homepage` | The front page, title "Home" |
| `/news` | News list |
| `/events/calendar` | Events calendar |
| `/employee-directory` | Employee directory |
| `/organization-chart` | Organization chart |
| `/documents` | Documents |

## Traps

- `/forum` returns 404 when the forum module is off. It is off after a default installation.
- `config:status` lists every object as "Only in DB", because the project has no exported config. That is normal here. Do not run `config:import`.
- `web/modules/openintranet_custom_modules/` is ignored by Git. An edit there works on the site and never reaches a commit.
