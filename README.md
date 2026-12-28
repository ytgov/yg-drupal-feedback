# YG Feedback as a Service for Drupal (yg_feedback)

A Drupal module that links to the Government of Yukon "Feedback as a service"
form. Responses are sent to the department running the program seeking feedback
via a SharePoint online list.

## Installing

Sites built on [lagoon-boutique-base-image](https://github.com/ytgov/lagoon-boutique-base-image)
get it from the base, which requires it. Other Drupal 11 sites:

```bash
composer require ytgov/yg-drupal-feedback
drush en yg_feedback
```

Composer installs it in `modules/contrib/yg_feedback` (with
`composer/installers`; the package sets `installer-name`). The package is on
[Packagist](https://packagist.org/packages/ytgov/yg-drupal-feedback).

## Setting it up on a site

1. Ask eServices to add the service to the Services Inventory (Title, Dept,
   French service title) and to check that the department has its
   "Feedback - DEPT" SharePoint list.
2. In **Configuration > Web services > YG Feedback as a Service for Drupal**
   (`/admin/config/services/feedback`), set:
   - **Service name**, English and French, exactly as the inventory's Title
     and French service title. The link is hidden while the English name is
     empty, and the status report warns.
   - **Style:** minimal ("Submit website feedback", usually under the
     copyright) or detailed (thumbs up and down, "Tell us about your
     experience using this digital service" and a short explanation, usually
     just above the footer).
   - **How the form opens:**
     - **New tab** (the default).
     - **Same tab:** the form replaces the page; people come back with the
       browser's Back button.
     - **Popup window,** with the page dimmed until it closes (a new tab on
       phones). Government of Yukon guidance is not to use popups: use a tab
       instead.
     - **Modal:** a dialog over the page. It doesn't work yet (see below).
   - **url_referrer:** sends the page's address, without its query string or
     fragment.
3. Place the block **YG Feedback as a Service link** in the theme's
   region, with its title hidden.
4. Export the config (`drush cex`), and test: start the open-text answer
   with "TEST" so eServices can tell it apart. Responses take 2 to 3 minutes
   to reach SharePoint.

The settings are in `yg_feedback.settings`:

```yaml
service_name:
  en: 'Digital Service Delivery Guide'
  fr: 'Guide de prestation des services numériques'
form_url:
  en: 'https://forms2.service.yukon.ca/…/submit-feedback-about-your-digital-service-experience.html'
  fr: 'https://forms2.service.yukon.ca/…/Parlez-nous-de-votre-experience-dutilisation-des-services-en-ligne.html?afAcceptLang=fr-ca'
style: detailed        # or minimal
open_mode: new_tab     # or same_tab, popup, modal
send_referrer: true
css_class: ''          # extra classes on the wrapper
```

The link is built as the instructions describe:
`FORM?onlineService=NAME&url_referrer=PAGE` (French: `…&afAcceptLang=fr-ca`).
The block adds `onlineService`, so it's cached per language; the browser adds
`url_referrer`. Languages other than French use the English form and name.

## The modal

The modal shows the form in a frame, in a dialog over the darkened page (full
screen on phones). **It doesn't work yet:** forms2.service.yukon.ca sends
`X-Frame-Options: SAMEORIGIN`, so browsers leave the frame blank. It needs the
forms team to allow framing by YG sites (for example
`Content-Security-Policy: frame-ancestors 'self' https://*.yukon.ca`, without
the `X-Frame-Options` header). Until then, use a tab.

The new and same tab modes are plain links: the module's JavaScript only adds
`url_referrer`. In the popup and modal modes, without JavaScript, or when a
browser blocks the popup, the link opens the form in a new tab, and so do
Ctrl-, Cmd-, Shift- and middle-clicks. A screen reader announces "(opens in a
new tab)" or "(opens in a new window)" for the new tab and popup modes.

## Styling it for a theme

The module's CSS is neutral: the text and the link take the theme's font and
colours. A theme can adjust it with:

- **CSS custom properties**, on `:root` or any ancestor:

  | Property | Default |
  |---|---|
  | `--yg-feedback-color` | `inherit` (text colour) |
  | `--yg-feedback-font-size` | `0.875rem` (detailed text) |
  | `--yg-feedback-title-font-size` | `1rem` |
  | `--yg-feedback-icon-size` | `2.25rem` (`1.75rem` on phones) |
  | `--yg-feedback-justify` | `flex-start` (`center`, `flex-end`) |
  | `--yg-feedback-padding` | `0` |
  | `--yg-feedback-background` | `transparent` |
  | `--yg-feedback-dialog-accent` | `#244c5a` (dialog buttons and header) |
  | `--yg-feedback-backdrop` | `rgb(0 0 0 / 0.6)` (the dimmed page) |

- **Classes:** `.yg-feedback` with `.yg-feedback--minimal` or
  `.yg-feedback--detailed`; `.yg-feedback__link`; in the detailed style
  `.yg-feedback__icons`, `.yg-feedback__icon`, `.yg-feedback__text`,
  `.yg-feedback__title`, `.yg-feedback__action` and `.yg-feedback__note`;
  the dialog is `.yg-feedback-dialog` (`--popup` or `--modal`).
- **Extra classes** from the settings, for a theme's own utility classes or
  a site-specific selector.
- **The template** `yg-feedback-link.html.twig`, copied into the theme. Keep
  the link's class, its `target` logic and its `data-yg-feedback*`
  attributes.

For example, centred white text on a dark band:

```css
.yg-feedback {
  --yg-feedback-justify: center;
  --yg-feedback-padding: 1.5rem 1rem;
  --yg-feedback-background: #244c5a;
  --yg-feedback-color: #fff;
}
.yg-feedback .yg-feedback__link { color: #fff; }
```

## French

The interface strings' French translations are in `translations/fr.po`,
imported by `drush locale:check && drush locale:update` (and cron). Only
"Formuler un commentaire" comes from the instructions; the detailed text's
French is a draft for eServices to confirm.

## Development and releases

- **Branches:** `1.x` is the release branch (a new major gets `2.x`). Change it
  through a pull request; CI (`checks`: composer.json, PHP, JavaScript, YAML
  and the `.po` files) must pass.
- **Releases** are tags on `1.x`, plain semantic versions without a `v`
  (`1.0.0`, `1.0.1`). Packagist picks them up through its GitHub hook. Tags
  can't be moved or deleted, so a bad release means the next patch version.
- **Reaching the sites:** a release reaches the boutique sites through the
  base: update the base's lock (`scripts/boutique.sh update
  ytgov/yg-drupal-feedback`), release the base, then roll it out
  (`scripts/boutique.sh rollout`). A new major also needs the base's
  requirement changed.
- Test a change on a site before releasing it: point the site's
  `composer.json` at a local checkout with a `path` repository, or copy the
  module into its `web/modules/custom/` temporarily (never alongside the
  installed copy: two copies of `yg_feedback` confuse Drupal).

## Licence

[MIT](LICENSE). Contributions: [CONTRIBUTING.md](CONTRIBUTING.md). Security
issues: [SECURITY.md](SECURITY.md), never a public issue.
