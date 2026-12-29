# Owner shared building blocks

Built in BQ-129 for `docs/product/owner-portal.md` §9. Every owner page uses these instead of its own copy.

| Block | Component | Notes |
|---|---|---|
| Page header | `<x-owner.page-header title purpose>` + `action` slot | One primary action per page |
| Tabs | `<x-owner.tabs :tabs="['key' => 'Label']" param="tab">` | Active tab in the URL; unknown value → first tab |
| Dock | `<x-owner.dock id title>` | Details beside the page from 1200 px, in place of the content below that; opening one closes the other |
| Panel head | `<x-ui.panel-head title description icon number tone>` | The coloured head of a panel or a step of a form; `aside` holds a badge, link or button. The panel needs `overflow-clip` |
| In-place form | `<x-owner.inline-form id title icon reopen-for>` | Adding or changing something without covering the page; `open-dialog` with its id, or `?buka={id}` in the address |
| First-time list | `<x-owner.first-time title description scene :hints>` + `action` slot | A list that never had anything in it. For "no result" use `x-ui.empty` |
| Booking panel | `$dispatch('open-booking-panel', { url })` | In the dock, rendered once by the layout; JSON contract in `booking-panel.blade.php` (filled by BQ-135) |
| Customer panel | `$dispatch('open-customer-panel', { url: route('owner.customers.panel', ['identifier' => …]) })` | Rendered once by the layout; JSON contract in `customer-panel.blade.php` (`GetCustomerPanel`, BQ-137). "Catat booking" opens the form page with the customer filled in |
| Catat booking | `<x-owner.walkin-form :slots-url :search-url>` | Lives on its own page, `owner.bookings.create`; slot and customer come from the address |
| Status badge | `<x-owner.status-badge type status>` | Labels and tones from `App\Support\StatusBadge` |
| Upgrade prompt | `<x-owner.upgrade-prompt feature plan>` | The page decides access through `EntitlementRules` |
| Gallery picker | `<x-owner.gallery-picker name :images>` (`model` binds the choice to page state) | One gallery per business (BQ-142): Layanan and Halaman Booking → Tampilan pick from it |
| Empty state | `<x-owner.empty-state title description action-label action-href>` | What it is, how to start, one button |
| Dialog | `<x-owner.dialog id title icon tone>` | Only for irreversible or rare changes; forms use the in-place form. `role="dialog"`, focus trap, Escape, focus returns to the trigger (`resources/js/owner/ui.js`) |
| Confirm dialog | `$dispatch('open-confirm', { title, message, formId, tone, icon, picture })` | Never native `confirm()`/`alert()` (guardrail `native-dialogs`) |
| Unsaved changes | `data-guard` on the form (`"edited"` after a refused save), `x-bind:data-dirty` when the form keeps its own state, `data-discard` on its own "Batalkan" link | `resources/js/owner/unsaved.js` asks before the page is left; for long forms, never for search or filters |
| Toast | session flashes, or `window.dispatchEvent(new CustomEvent('toast', { detail: { type, message } }))` | The only place a flash message appears. A validation message that already stands at its field gives no toast; the page moves to the field |
| Permission denied, not found | `resources/views/errors/403.blade.php`, `errors/owner.blade.php` | Inside the owner shell; never repeats the exception message |
| Calendar legend | `<x-owner.block-legend>` | The states of a booking block; the same fills as `bq-block-*` |
| Services in a form | `@include('owner.partials.service-choices')` | Even grid of services with their pictures |

## Visual system (BQ-162, Variation 4)

Primitives live in `resources/views/components/ui/` and are styled by the `bq-*` component classes in `resources/css/shared/bq-components.css`.

| Component | Use | Class behind it |
|---|---|---|
| `<x-ui.button variant size icon href>` | Every action. `primary` once per view; `danger` (outlined) for destructive actions, `danger-solid` only inside a confirm | `bq-btn bq-btn-{variant}` |
| `<x-ui.field label for name hint required>` + `<x-ui.input>` / `<x-ui.select>` / `<x-ui.textarea>` | Form fields with inline errors and `aria-invalid` | `bq-label`, `bq-input`, `bq-hint` |
| `<x-ui.panel title description flush>` + `actions` slot | A group of rows on a white card with a soft shadow | `bq-panel` |
| `<x-ui.stat label value context hero :supporting>` | One headline figure and optional supporting figures keyed by label | `bq-panel`, `bq-num` |
| `<x-ui.badge tone>` | Tones other than booking/payment states (those use `x-owner.status-badge`) | `bq-badge` |
| `<x-ui.list-row href>` + `leading`/`trailing` slots | Rows inside a panel, never cards per row | — |
| `<x-ui.filter-bar :active>` + `search`/`actions` slots | List filters; on phones only search and "Filter (n)" show | `bq-count` |
| `<x-ui.avatar name>`, `<x-ui.skeleton lines label>` | Initials and labelled loading placeholders | — |
| `<x-ui.table :columns label selectable actions>` | Up to five data columns, with `note` and `selection` slots | `bq-table` |
| `<x-ui.table.row group muted two-lines>` + `<x-ui.table.cell phone title wrap align>` | Group headings, selection, and a visible row action. Phone cells use `main`, `subtitle` and `end` | `bq-table-row` |
| `<x-ui.table-note>` + `action` slot | One shared fact above the table | — |
| `<x-ui.status-dot tone>` | One status label with a dot. Pass the label from the status formatter | — |
| `<x-ui.kv :items>` | Definition list, keyed by label. Use the slot for custom `dt` and `dd` markup | — |
| `<x-ui.banner title description tone>` + `action` slot | A page-level message. Tones are `neutral`, `warning`, `danger` | — |
| `<x-ui.error-block title description>` + `action` slot | An inline alert with recovery actions | — |
| `<x-ui.menu id label>` | Row menu. Slot items are links or buttons with `role="menuitem"` and `tabindex="-1"` | — |
| `<x-ui.segmented label :options selected name>` | With `name`, native radios keyed by value. Without it, pass links as `['label' => …, 'href' => …]` keyed by value | — |
| `<x-ui.checkbox label hide-label>`, `<x-ui.switch label description>`, `<x-ui.radio-card label description>` | Pass native input attributes such as `name`, `value`, `checked` and `disabled` | — |
| `<x-ui.sheet id title description>` + `footer` slot | Bottom overlay with the shared dialog focus behavior and events | — |
| `<x-ui.form-section title description>` | A group of related controls with a fieldset legend | — |
| `<x-ui.mini-bar :value :total unit>`, `<x-ui.duration :minutes>` | A labelled proportion and a duration in Indonesian | — |
| `<x-ui.service-image :src name>` | The picture of a service, wherever it is named | — |
| `<x-ui.fill-line :value label now>` | The thin line that always means "how full" | — |
| `<x-ui.week-bars :items label total :short>` | Days of a longer period on a narrow page, seven at a time | — |
| `<x-ui.seats :taken :capacity past small>` | The seats of a class; say the numbers in words beside it | — |
| `<x-ui.bars :items label>`, `<x-ui.heatmap>` | One series as bars, touch or slide to read a value; busy and quiet hours | — |
| `<x-ui.choice-chip label type>`, `<x-ui.stepper name label value>` | A choice as a filled chip; a number with minus and plus | `bq-choice` |
| `<x-ui.rings icon tone>` | Icon in rings for empty, result and confirm screens | — |
| `<x-ui.date-tile>`, `<x-ui.date-nav>`, `<x-ui.stars>` | A date, stepping through dates, a rating | — |
| `<x-ui.empty title description icon>` + `action` slot | A page or panel empty state | — |

### Daily schedule

Use `x-ui.day-grid` for the desktop calendar. It has one row per service (or unit) and shows all of them, without a limit. `ArrangeDayGrid` prepares the rows, the lanes and the time offsets; `ArrangeWeekGrid` does the same for the week, one cell per service and day.

Give each row a cell for every data column. In selectable tables, use the `selection` slot in each row. In tables with actions use the `action` slot in each row, even if it is empty. To show a phone subtitle, use either a `phone="subtitle"` cell or the main cell's `subtitle` slot. Give truncated text a full `title`. Use `two-lines` for the two-line desktop row height, and `data-density="compact"` on the owner body for compact rows.

Markup that cannot use a component (Alpine templates, class variables) uses the same classes. Raw Tailwind palette colours and hex values do not appear in owner views; amounts and times use `bq-num`.

## Restraint rules (adopted into `.ai/rules/frontend.md` by BQ-162)

- Colours only from the `bq-*` tokens in `resources/css/shared/base.css`; no hard-coded hex in new owner views.
- Use sentence case and at least 13 px for text. Badges, tab counts and phone navigation labels may use 12 px. Use tabular figures for times and amounts, and Barlow Semi Condensed for clock times and headline figures.
- No infinite animations, decorative gradients, hover lift on cards, emoji in UI, or uppercase micro-labels.
- One active-state signal per navigation item; motion only in answer to an action, and none under `prefers-reduced-motion`.
