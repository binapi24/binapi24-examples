# BinAPI24 API examples

[BinAPI24](https://binapi24.com/) is a BIN lookup API. Send the first 6 to 8 digits of a payment card
(the BIN, also called IIN) and get back the issuing bank, country, card brand, credit or debit type, and
whether the card is prepaid or commercial, as one flat JSON object.

This repository holds runnable examples of one lookup in curl, JavaScript, Python and PHP, a Postman
collection, and a link to the OpenAPI definition.

## Get a key

BinAPI24 is sold through RapidAPI. Subscribe at
[rapidapi.com/binapi24/api/binapi241](https://rapidapi.com/binapi24/api/binapi241) (the Basic plan is
free) and put your key in an environment variable:

```sh
export RAPIDAPI_KEY="your RapidAPI key"
```

Every request sends two headers: `X-RapidAPI-Key` with your key and `X-RapidAPI-Host` with
`binapi241.p.rapidapi.com`. The examples read the key from `RAPIDAPI_KEY`; the code itself only has
the placeholder `YOUR_RAPIDAPI_KEY`, and each example stops with "Set RAPIDAPI_KEY to your RapidAPI key"
while the key is not set.

To try a lookup by hand first, without a key, use the form at [binapi24.com](https://binapi24.com/)
(5 lookups in a row, 20 a day).

## Send the BIN, not the card number

Every example takes the first 6 to 8 digits of a card and refuses anything longer. Cut the number on
your side and no full card number ever leaves your system. Send 8 digits when you have them; with 6 you
get the answer for the whole range.

## Examples

| Language | File | Run | Tried with |
| --- | --- | --- | --- |
| curl | [`curl/lookup.sh`](curl/lookup.sh) | `sh curl/lookup.sh 52294896` | curl 8.7 |
| JavaScript | [`javascript/lookup.mjs`](javascript/lookup.mjs) | `node javascript/lookup.mjs 52294896` | Node.js 18 and 26, no packages |
| Python | [`python/lookup.py`](python/lookup.py) | `python3 python/lookup.py 52294896` | Python 3.9, no packages |
| PHP | [`php/lookup.php`](php/lookup.php) | `php php/lookup.php 52294896` | PHP 8.1 and 8.6, with the curl extension |

The JavaScript, Python and PHP examples print one line and the whole answer:

```text
MASTERCARD CREDIT, SANTANDER UK PLC, UNITED KINGDOM
{
  "bin_number": "52294896",
  "card_brand": "MASTERCARD",
  "card_type": "CREDIT",
  "card_category": "NEW WORLD",
  "is_commercial": false,
  "is_prepaid": false,
  "currency_code": "GBP",
  "country": "UNITED KINGDOM",
  "country_code": "GB",
  "bank": "SANTANDER UK PLC",
  "bank_website": "http://www.santander.co.uk",
  "bank_phone": "",
  "is_valid": true
}
```

The same lookup is also a POST, with the BIN in a JSON body, for code that keeps card digits out of
URLs and access logs:

```sh
curl https://binapi241.p.rapidapi.com/bin-lookup \
  -H "X-RapidAPI-Key: $RAPIDAPI_KEY" \
  -H "X-RapidAPI-Host: binapi241.p.rapidapi.com" \
  -H "Content-Type: application/json" \
  -d '{"bin_number": "52294896"}'
```

## The answer

| Field | Type | Meaning |
| --- | --- | --- |
| `bin_number` | string | The BIN the answer is for |
| `card_brand` | string | Card network: `VISA`, `MASTERCARD`, `AMEX`, ... |
| `card_type` | string | `DEBIT`, `CREDIT` or `CHARGE CARD` |
| `card_category` | string | Product level, for example `CLASSIC`, `PLATINUM`, `WORLD`, `BUSINESS`; may be empty |
| `is_commercial` | boolean | Business or corporate card |
| `is_prepaid` | boolean | Prepaid or gift card |
| `currency_code` | string | ISO 4217 currency of the issuing country |
| `country`, `country_code` | string | Issuing country: name and ISO 3166 alpha-2 code |
| `bank` | string | Issuing bank |
| `bank_website`, `bank_phone` | string | Issuer contact details; empty when unknown |
| `is_valid` | boolean | `false` when the BIN is not recognised |
| `ip_country_code` | string | Only when the request included `ip`. ISO 3166 alpha-2, or empty when unknown |
| `ip_country` | string | Only when the request included `ip`. English name, in upper case, or empty when unknown |
| `ip_matches_bin` | boolean or null | Only when the request included `ip`. `true` when the codes match, `false` when both are known and differ, `null` when either is unknown |

A BIN that is not recognised still answers `200`, with `"is_valid": false` and the other fields
empty, so one code path handles both.

Pass `ip` (a query on GET, a field in the POST body) to add the three `ip_` fields. The POST keeps the
address out of URLs and access logs, as it does card digits. Leave it out and
the object is the one above. `null` is not a mismatch. A mismatch is common for VPNs, travellers and
corporate cards, so treat it as a signal. [IP Geolocation by DB-IP](https://db-ip.com).

## Errors

| Status | When |
| --- | --- |
| `400` | The BIN has fewer than 6 digits or contains other characters, the body of a POST is not JSON or has no string in `bin_number`, or `ip` was sent and is not one IP address; the `error` field says which |
| `401` | No `X-RapidAPI-Key` header |
| `403` | A key RapidAPI does not know, or one that is not subscribed to BinAPI24: check the key first, then your subscription |
| `429` | Your plan's rate limit, or the monthly quota of the free Basic plan, is reached |
| `500` | The lookup is unavailable for the moment; try again in a few minutes |

## OpenAPI and Postman

- OpenAPI 3.0 definition: [binapi24.com/openapi.json](https://binapi24.com/openapi.json)
- Postman collection: [`postman/BinAPI24.postman_collection.json`](postman/BinAPI24.postman_collection.json).
  Import it, then set the collection variable `rapidapi_key` to your key.

## Tutorials

Longer examples, in Node.js and Python, on the RapidAPI listing:

- [Block prepaid cards on a free trial](https://rapidapi.com/binapi24/api/binapi241/tutorials/block-prepaid-cards-on-a-free-trial)
- [Flag a card whose country differs from the customer's](https://rapidapi.com/binapi24/api/binapi241/tutorials/flag-a-card-whose-country-differs-from-the-customer%27s)
- [Show the card brand and issuing bank while the customer types](https://rapidapi.com/binapi24/api/binapi241/tutorials/show-the-card-brand-and-issuing-bank-while-the-customer-types)

## Good to know

- Call the API from your server. The gateway allows cross-origin (CORS) requests from any origin, but a
  key in a web page is a key anyone can read.
- One BIN per request; there is no batch endpoint.
- An answer older than 30 days is re-checked the next time that BIN is looked up.
- Issuers add, sell and retire BIN ranges all the time, so no BIN source is right for every card. Use
  the answer as a signal for routing, pricing and risk checks, not as proof of who holds the card.
- Terms of use: [binapi24.com/terms](https://binapi24.com/terms). Support: support@binapi24.com.
