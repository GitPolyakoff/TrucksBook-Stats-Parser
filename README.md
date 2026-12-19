# TrucksBook Unofficial API & Banner Generator

A database-free PHP project that generates dynamic PNG banners and serves an unofficial JSON API for [TrucksBook](https://trucksbook.eu/) drivers and companies. Show your latest ETS2 progress in a forum signature, on a personal website or on a VTC page without updating the image by hand.

## How it works & why this exists

Since [TrucksBook](https://trucksbook.eu/) does not offer a public API for third-party developers, this project reads the same pages you can view in a browser without signing in.

When you request a banner or JSON data, the PHP script uses cURL to fetch the public driver or company page and the relevant statistics tabs. It parses the HTML with DOM and XPath to extract ETS2 and ATS stats, frequent deliveries, company details, awards and timeline events.

For banner requests, PHP uses GD to draw a PNG with the driver's profile and lifetime ETS2 stats. For API requests, it returns the extracted data as JSON for use in websites, bots and other apps.

## Banner Usage

You can use my public generator without hosting anything yourself. Replace `YOUR_ID_HERE` with the number at the end of your TrucksBook profile URL.

```text
https://thurstan.p-host.in/trucksbook/banner.php?id=YOUR_ID_HERE
```

### Banner Example

For [profile ID `567363`](https://trucksbook.eu/profile/567363), use [this banner URL](https://thurstan.p-host.in/trucksbook/banner.php?id=567363).

**Result**

![TrucksBook Banner Example](https://thurstan.p-host.in/trucksbook/banner.php?id=567363)

The transparent 800 × 200 banner displays your avatar, name, flag, country, ID, lifetime ETS2 distance and delivery count. It works best on a dark background.

**Example on a forum**

<img width="779" height="393" alt="TrucksBook banner embedded in a forum signature" src="https://github.com/user-attachments/assets/1c11b244-41c1-49dd-8863-0050b46cc3d9" />

### Embed your banner

**Markdown**

```markdown
![My TrucksBook stats](https://thurstan.p-host.in/trucksbook/banner.php?id=567363)
```

**BBCode**

```bbcode
[img]https://thurstan.p-host.in/trucksbook/banner.php?id=567363[/img]
```

---

## Quick links

Use the numeric ID from the relevant [driver](https://trucksbook.eu/profile/5) or [company](https://trucksbook.eu/company/11) page.

| Request | Example |
| --- | --- |
| ETS2 lifetime banner | [banner.php?id=567363](https://thurstan.p-host.in/trucksbook/banner.php?id=567363) |
| Driver JSON | [api.php?id=5](https://thurstan.p-host.in/trucksbook/api.php?id=5) |
| Driver with monthly stats and owned DLCs | [api.php?type=profile&id=5&include=monthly,dlcs](https://thurstan.p-host.in/trucksbook/api.php?type=profile&id=5&include=monthly,dlcs) |
| Company JSON | [api.php?type=company&id=11](https://thurstan.p-host.in/trucksbook/api.php?type=company&id=11) |
| Company with monthly stats | [api.php?type=company&id=11&include=monthly](https://thurstan.p-host.in/trucksbook/api.php?type=company&id=11&include=monthly) |

## JSON API

Use GET with a positive decimal `id` (1–19 digits, no leading zeros). The optional `type` is `profile` by default or `company`. Use `include=monthly` for the current month, `include=dlcs` for driver DLCs, or combine both with a comma. Optional sections require extra requests to TrucksBook.

```js
async function getTrucksBook(type, id) {
  const params = new URLSearchParams({ type, id, include: "monthly" });
  const response = await fetch("https://thurstan.p-host.in/trucksbook/api.php?" + params);
  const data = await response.json();
  if (!response.ok) throw new Error(data.error);
  return data;
}

const driver = await getTrucksBook("profile", 5);
console.log(driver.user.username, driver.games.ets2.lifetime?.distance_km);
if (driver.user.company_id) {
  const company = await getTrucksBook("company", driver.user.company_id);
  console.log(company.company.name, company.management);
}
```

### Shared fields

Both responses contain `games.ets2`, `games.ats` and an `awards` array. Example excerpt with illustrative numbers:

```json
{
  "games": {
    "ets2": {
      "lifetime": { "distance_km": 319227, "deliveries": 690 },
      "monthly": { "distance_km": 1200, "deliveries": 3 }
    },
    "ats": {
      "lifetime": { "distance_mi": 850, "deliveries": 2 },
      "monthly": { "distance_mi": 0, "deliveries": 0 }
    }
  }
}
```

Distances and delivery counts are integers for the default truck overview. The distance key follows the displayed unit. Each visible award includes `title`, `description`, `game_icon` and `trophy_color`. Lists reflect the public page and may show only part of the history.

### Driver response

| Field | Contents |
| --- | --- |
| `user` | String `id`, `profile_url`, `username`, `country`, `flag_url`, `avatar_url`, `background_url`, plain-text `description`, `followers`, `following`, `badges`, and `is_premium` based on the visible Premium icon. |
| `user.created_at` | ISO timestamp if the account creation event is visible. |
| `user.company` | Original display label, including the role or “Loner”. Separate fields `company_id`, `company_name` and `company_role` are null when unavailable. |
| `limits` | Displayed `period` and `items` with `game`, `current`, `target`, `unit`, `progress` and `categories`. |
| `news_feed[]` | `event`, `date`, `company_name`, `company_id`, `status_change`, `status_changed_at` and `until` when shown. |
| `games.<game>.frequent_deliveries` | `job_type`, `cargo`, `parking_problems`, `from` and `to` (city, country, flag_url), `sender_company`, `receiver_company`, `sender_company_image`, `receiver_company_image`, and `truck` (model, brand_image). |
| `games.<game>.owned_dlcs[]` | With `include=dlcs`, each checked DLC has `name`, `steam_url` and `image_url`. |

For compatibility, top-level `lifetime_stats` and `frequent_deliveries` mirror the ETS2 values.

### Company response

| Field | Contents |
| --- | --- |
| `company` | String `id`, `url`, `name`, `tag`, `country`, `flag_url`, `logo_url`, `created_on` (YYYY-MM-DD), `followers` and plain-text `description`. |
| `company.has_application_form` | Whether an application button is visible. Applying may require login. |
| `management[]` | Public managers with `id`, `username`, `role`, `country`, `flag_url`, `avatar_url` and `is_premium`. This list covers management only. |
| `rules` | `active_modes` by game, `limits` as displayed for all games or individual games, and `notes`. |

### Missing data and errors

A failed or unrecognized statistics tab returns `null` for that section. A reported zero stays zero. Missing text can be empty, and lists can be empty. Treat user-provided strings as plain text. Cache responses in your application and avoid frequent polling.

Errors return JSON such as `{"error":"Expected a positive numeric id"}`.

| HTTP status | Meaning |
| --- | --- |
| `400 Bad Request` | The ID is missing or invalid, or the requested `type` or `include` option is unsupported. |
| `404 Not Found` | TrucksBook returned a 404 for the requested driver or company page. |
| `500 Internal Server Error` | The banner generator could not load `font.ttf`. |
| `502 Bad Gateway` | The script could not fetch or parse the main TrucksBook page, or the ETS2 stats needed for the banner were unavailable. |

Changes to public TrucksBook pages or labels can affect data extraction.

## Self-hosting

Use PHP 8.2+ with cURL (multi), DOM/libxml and JSON. Banners also require GD with PNG and FreeType support, mbstring and the included font. Enable outbound HTTPS to `trucksbook.eu` and configure a current CA trust store for cURL.

Upload the entire `trucksbook/` folder to your web root. Keep the folder name and structure intact so that the endpoints are available under `/trucksbook/`.

| Files inside `trucksbook/` | Purpose |
| --- | --- |
| `api.php` | JSON requests and optional tabs |
| `banner.php`, `font.ttf` | PNG rendering |
| `badge.php` | Compatibility entry point |
| `http.php`, `html.php` | HTTP requests, validation and shared HTML parsing |
| `profile.php`, `company.php` | Driver and company parsers |

Both banner entry points accept `format=json`. Append `&debug=1` to a PNG request to inspect the raw ETS2 overview as plain text.

### Local preview

Run `php -S 127.0.0.1:8080` from the repository root and open [the driver API](http://127.0.0.1:8080/trucksbook/api.php?id=5), [the company API](http://127.0.0.1:8080/trucksbook/api.php?type=company&id=11) or [the banner](http://127.0.0.1:8080/trucksbook/banner.php?id=567363). On Windows, use an ASCII-only project path if FreeType cannot open the font.

---

<p align="center">
  <sub><em><strong>Disclaimer:</strong> This project is unofficial and is not affiliated with, endorsed by, or connected to TrucksBook. It makes read-only HTTP requests to public driver and company pages and their statistics tabs. Please cache responses and avoid excessive requests.</em></sub>
</p>
