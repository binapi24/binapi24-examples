"""Look up one BIN with BinAPI24 through RapidAPI. Python 3.9 or later, no packages.

Send only the BIN, the first 6 to 8 digits of the card number: never the whole number.

    RAPIDAPI_KEY=your-key python3 lookup.py 52294896
"""

import json
import os
import re
import sys
import urllib.error
import urllib.request

HOST = "binapi241.p.rapidapi.com"
KEY = os.environ.get("RAPIDAPI_KEY") or "YOUR_RAPIDAPI_KEY"


def look_up_bin(bin_number):
    # The key is not set, or still the placeholder: the gateway would answer 403 as if you had no subscription.
    if KEY.startswith("YOUR_"):
        raise ValueError("Set RAPIDAPI_KEY to your RapidAPI key")
    if not re.fullmatch(r"[0-9]{6,8}", bin_number):
        raise ValueError("Pass the first 6 to 8 digits of the card only")
    request = urllib.request.Request(
        f"https://{HOST}/bin-lookup/{bin_number}",
        # The gateway refuses urllib's own User-Agent (403, "error code: 1010"): send one of your own.
        headers={"X-RapidAPI-Key": KEY, "X-RapidAPI-Host": HOST, "User-Agent": "binapi24-example/1.0"},
    )
    try:
        with urllib.request.urlopen(request, timeout=10) as response:
            return json.load(response)
    except urllib.error.HTTPError as error:
        # 401: no key was sent. 403: check your key and your subscription. 429: your plan's limit is reached.
        raise RuntimeError(f"BIN lookup answered {error.code}: {error.read().decode()}") from error


if __name__ == "__main__":
    card = look_up_bin(sys.argv[1] if len(sys.argv) > 1 else "52294896")
    if card["is_valid"]:
        print(f"{card['card_brand']} {card['card_type']}, {card['bank']}, {card['country']}")
    else:
        print("BIN not recognised")
    print(json.dumps(card, indent=2))
