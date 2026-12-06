# Translations

The interface ships in English and French; screens not yet rebuilt for the new interface (dashboard, server and user pages) still hold English literals and are translated as #222–#229 rebuild them (`enabled_locales` in `config/packages/translation.yaml`). **English is the source language**: write every user-facing string in English, in the template or the code, and use that English text as the translation key. `en` has no catalogue; French lives in `translations/messages.fr.yaml` (interface) and `translations/validators.fr.yaml` (constraint messages and form errors).

## Routing a String Through the Translator

- Templates: `{{ 'Save changes'|trans }}`; parameters as `%name%`: `{{ 'Server "%name%" deleted.'|trans({'%name%': server.name}) }}`.
- Flash messages: `$this->addFlash('success', t('Profile updated.'))`. The base layout renders flashes with `|trans`.
- Form options that take text (`placeholder`, `help`): a `TranslatableMessage`.
- Constraint messages and `buildViolation()` strings: plain English; the validator translates them in the `validators` domain.
- A `FormError` added by hand: translate it first, `$translator->trans('…', domain: 'validators')`, since Twig prints form errors as they are.
- Leave these as they are: Assetto Corsa vocabulary (track and car names, GUID, Sol), container slugs, ports, cron expressions, commands, console output.

## Keeping French Complete

Add the French entry in the same change as the English string. `bin/console debug:translation fr --only-missing` exits non-zero on a missing key; `castor lint` and the CI Lint job run it. It only sees strings it can extract — `|trans` literals, `t()` and `->trans()` calls, inline constraint `message:` arguments — so a constraint's default message property, a `buildViolation()` literal or a form type's `invalid_message` has to be added to `validators.fr.yaml` by hand.

## Locale

`App\EventListener\LocaleListener` picks the request locale: the user's `locale`, else the instance default (`InstanceSettings::defaultLocale`), else `en`. Visitors on public pages pick one with `?lang=`, kept in the session. Format dates and numbers with the `twig/intl-extra` filters (`format_datetime`, `format_number`), which follow that locale.
