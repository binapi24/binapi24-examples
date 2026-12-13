// Look up one BIN with BinAPI24 through RapidAPI. Node.js 18 or later, no packages.
// Send only the BIN, the first 6 to 8 digits of the card number: never the whole number.
//
//   RAPIDAPI_KEY=your-key node lookup.mjs 52294896

const HOST = "binapi241.p.rapidapi.com";
const KEY = process.env.RAPIDAPI_KEY || "YOUR_RAPIDAPI_KEY";

async function lookUpBin(bin) {
  // The key is not set, or still the placeholder: the gateway would answer 403 as if you had no subscription.
  if (KEY.startsWith("YOUR_")) throw new Error("Set RAPIDAPI_KEY to your RapidAPI key");
  if (!/^\d{6,8}$/.test(bin)) throw new Error("Pass the first 6 to 8 digits of the card only");
  const response = await fetch(`https://${HOST}/bin-lookup/${bin}`, {
    headers: { "X-RapidAPI-Key": KEY, "X-RapidAPI-Host": HOST },
    signal: AbortSignal.timeout(10_000),
  });
  // 401: no key was sent. 403: check your key and your subscription. 429: your plan's limit is reached.
  if (!response.ok) throw new Error(`BIN lookup answered ${response.status}: ${await response.text()}`);
  return response.json();
}

const card = await lookUpBin(process.argv[2] ?? "52294896");
console.log(
  card.is_valid
    ? `${card.card_brand} ${card.card_type}, ${card.bank}, ${card.country}`
    : "BIN not recognised",
);
console.log(JSON.stringify(card, null, 2));
