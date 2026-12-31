#!/usr/bin/env bash
# Builds the small shop the landing page shows: PHP, TypeScript, CSS and HTML, a board, one Contract that waits for a
# decision with the agent's explanation, and one approved task whose change is not committed yet.
# Agent Loop's own records come from the owner CLI, never from this script.
# usage: AGENT_LOOP_BIN=<agent-loop> site/demo-project.sh <project-dir>     (the directory must not exist yet)
set -euo pipefail
AL="${AGENT_LOOP_BIN:?set AGENT_LOOP_BIN to the agent-loop executable}"
[ $# -eq 1 ] || { echo "usage: demo-project.sh <project-dir>" >&2; exit 2; }
[ ! -e "$1" ] || { echo "demo-project.sh: $1 already exists" >&2; exit 2; }
command -v jq > /dev/null || { echo "demo-project.sh: jq is not installed" >&2; exit 2; }
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
mkdir -p "$1"
cd "$1"

al() { "$AL" "$@" > /dev/null; }
commit() { git add -A; git commit -q -m "$1"; }

git init -q -b main .
git config user.name "Ada Example"
git config user.email ada@example.invalid
git config commit.gpgsign false

mkdir -p src assets templates lang
cat > README.md <<'TXT'
# Shop

The cart and the checkout of a small shop.
TXT
cat > composer.json <<'TXT'
{
  "name": "example/shop",
  "require": { "php": ">=8.3" },
  "autoload": { "classmap": ["src/"] },
  "scripts": { "test": "php -l src/Discount.php" }
}
TXT
cat > package.json <<'TXT'
{
  "name": "shop",
  "private": true,
  "type": "module",
  "scripts": { "test": "tsc --noEmit" },
  "devDependencies": { "typescript": "^5.9.0" }
}
TXT
printf '{\n  "compilerOptions": { "strict": true, "lib": ["es2022", "dom"] },\n  "include": ["assets"]\n}\n' > tsconfig.json
cat > src/Discount.php <<'TXT'
<?php

declare(strict_types=1);

final class Discount
{
    public function __construct(private CouponStore $coupons) {}

    public function percentFor(Order $order): int
    {
        if ($order->total() < 5000) {
            return 0;
        }
        $coupon = $this->coupons->find($order->couponCode());
        if ($coupon === null || $coupon->isExpired()) {
            return 5;
        }

        return max(5, $coupon->percent());
    }
}
TXT
cat > src/Checkout.php <<'TXT'
<?php

declare(strict_types=1);

/** Turns an order into the amount that is booked. */
final class Checkout
{
    public function __construct(
        private Discount $discount,
        private Ledger $ledger,
    ) {}

    public function pay(Order $order): int
    {
        $percent = $this->discount->percentFor($order);
        $due = intdiv($order->total() * (100 - $percent), 100);
        $this->ledger->book($order->id(), $due);

        return $due;
    }

    public function preview(Order $order): Summary
    {
        $percent = $this->discount->percentFor($order);

        return new Summary(
            total: $order->total(),
            percent: $percent,
            due: intdiv($order->total() * (100 - $percent), 100),
        );
    }
}
TXT
cat > src/Order.php <<'TXT'
<?php

declare(strict_types=1);

final class Order
{
    public function __construct(
        private string $id,
        private int $total,
        private string $couponCode,
        private CustomerGroup $customerGroup,
    ) {}

    public function id(): string { return $this->id; }
    public function total(): int { return $this->total; }
    public function couponCode(): string { return $this->couponCode; }
    public function customerGroup(): CustomerGroup { return $this->customerGroup; }
}
TXT
printf '<?php\n\ndeclare(strict_types=1);\n\nenum CustomerGroup\n{\n    case Retail;\n    case Wholesale;\n}\n' > src/CustomerGroup.php
printf '<?php\n\ndeclare(strict_types=1);\n\nfinal class Coupon\n{\n    public function __construct(private int $percent, private int $expires) {}\n\n    public function percent(): int { return $this->percent; }\n    public function isExpired(): bool { return $this->expires < time(); }\n}\n' > src/Coupon.php
printf '<?php\n\ndeclare(strict_types=1);\n\ninterface CouponStore\n{\n    public function find(string $code): ?Coupon;\n}\n' > src/CouponStore.php
printf '<?php\n\ndeclare(strict_types=1);\n\ninterface Ledger\n{\n    public function book(string $orderId, int $cents): void;\n}\n' > src/Ledger.php
printf '<?php\n\ndeclare(strict_types=1);\n\nfinal class Summary\n{\n    public function __construct(\n        public readonly int $total,\n        public readonly int $percent,\n        public readonly int $due,\n    ) {}\n}\n' > src/Summary.php
cat > assets/money.ts <<'TXT'
/** 1234 becomes "12.34 €". */
export function money(cents: number): string {
  return `${(cents / 100).toFixed(2)} €`;
}
TXT
cat > assets/cart.ts <<'TXT'
import { money } from "./money";

interface Summary {
  total: number;
  percent: number;
  due: number;
}

export function showSummary(box: HTMLElement, summary: Summary): void {
  const total = box.querySelector(".cart-total");
  if (total === null) {
    return;
  }
  total.textContent = money(summary.total);
}

export async function loadSummary(box: HTMLElement): Promise<void> {
  const answer = await fetch("/cart/summary");
  showSummary(box, await answer.json());
}
TXT
cat > assets/cart.css <<'TXT'
.cart {
  display: grid;
  gap: 0.5rem;
}

.cart-total {
  font-weight: 700;
}
TXT
cat > templates/cart.html <<'TXT'
<!doctype html>
<html lang="en">
  <head>
    <title>Your cart</title>
    <link rel="stylesheet" href="../assets/cart.css">
    <script type="module" src="../assets/cart.ts"></script>
  </head>
  <body>
    <section class="cart">
      <h1>Your cart</h1>
      <p class="cart-total"></p>
    </section>
  </body>
</html>
TXT
echo '{ "cart.empty": "Your cart is empty." }' > lang/en.json
commit "Cart and checkout"

al setup scaffold --prefix=SHOP
commit "Set up Agent Loop"

card() { al board card create "$@"; }
card SHOP-1 --title="12 percent for wholesale orders" --lane=READY --brief="Wholesale customers get 12 percent from 50 euros on, unless their coupon is better." --validation="composer test"
card SHOP-2 --title="Show the discount in the cart" --lane=READY --brief="The cart shows the total only. Show the discount and what is left to pay." --validation="npm test"
card SHOP-3 --title="Keep the coupon after login" --lane=READY --brief="A coupon entered before the login is lost after it."
card SHOP-4 --title="Send the invoice as PDF" --lane=READY --brief="Attach the invoice to the confirmation mail."
card SHOP-5 --title="Remember the last delivery address" --lane=BACKLOG --summary="Asked for by three customers."
card SHOP-6 --title="Round each line, not the sum" --lane=BACKLOG --summary="The tax office wants it per line."
card SHOP-7 --title="Faster search for articles" --lane=READY --brief="Search takes two seconds with 40,000 articles."
al board card update SHOP-1 --priority=1
al board card update SHOP-2 --priority=2
al board card claim SHOP-2 --by=claude --expires=2099-01-01T00:00:00+00:00 --move-to-doing
al board card update SHOP-4 --summary="Waits for the new mail account."
al board card move SHOP-4 --to=BLOCKED
commit "Plan the next tasks"

# Two tasks are approved by a named person; an approval needs the digest the owner printed for the plan.
approved() { # <task> <plan options...>
  local task="$1" plan; shift
  plan="$("$AL" workflow plan "$task" --by claude --format=json "$@")"
  al workflow approve "$task" --revision 1 --by "Ada Example" \
    --contract-sha256 "$(jq -r '.human_decision.action' <<< "$plan" | grep -o 'sha256:[0-9a-f]\{64\}')"
}
approved SHOP-2 --file assets/cart.ts --file assets/cart.css --file templates/cart.html --validation "npm test" \
  --goal "Show the discount and the amount to pay in the cart." --acceptance "Without a discount the cart looks as today."
approved SHOP-3 --file src/CouponStore.php --file src/Order.php --validation "composer test" \
  --goal "A coupon that was entered before the login still counts after it."
al board card move SHOP-3 --to=DOING --actor="Ada Example"

# SHOP-1 waits for its approval, with what the agent explains about it.
al workflow plan SHOP-1 --by claude --file src/Discount.php --file tests/DiscountTest.php \
  --goal "Wholesale customers get 12 percent on orders of 50 euros or more, unless their coupon is better. Everybody else pays as today." \
  --non-goal "Prices and coupons of other customers" --acceptance "A better coupon still wins, and the two are not added." \
  --validation "composer test" --format=json
al map build
commit "Contracts for the next two tasks"
"$AL" workflow explain SHOP-1 --template > "$tmp/template.json"
cat > "$tmp/text.json" <<'TXT'
{
  "title": "12 percent for wholesale orders of 50 euros or more",
  "summary": "Today the discount ignores who buys. An order of 50 euros or more gets 5 percent, or the percent of a valid coupon when that is higher.\n\nThe plan: Discount::percentFor reads the customer group and starts from 12 percent instead of 5 for wholesale. A better coupon still wins, and the two are never added.",
  "blocks": [
    {
      "kind": "table",
      "title": "What changes",
      "columns": ["Situation", "Today", "Then"],
      "rows": [
        ["Any order under 50 euros", "0 percent", "0 percent"],
        ["Wholesale, no valid coupon", "5 percent", "12 percent"],
        ["Wholesale, coupon above 12", "the coupon", "the coupon"],
        ["Everybody else", "5, or a higher coupon", "5, or a higher coupon"]
      ]
    },
    {
      "kind": "diagram",
      "title": "How the percent is found",
      "mermaid": "flowchart LR\n  subgraph before [Today]\n    b1[\"Checkout::pay\"] --> b2[\"Discount::percentFor\"]\n    b2 -->|under 50| b3[\"0\"]\n    b2 -->|50 or more| b4[\"CouponStore::find\"]\n    b4 -->|none or expired| b5[\"5\"]\n    b4 -->|valid| b6[\"higher of 5 and coupon\"]\n  end\n  subgraph after [Then]\n    a1[\"Checkout::pay\"] --> a2[\"Discount::percentFor\"]\n    a2 -->|under 50| a3[\"0\"]\n    a2 -->|50 or more| a4[\"Order::customerGroup\"]\n    a4 -->|wholesale: 12, else 5| a5[\"CouponStore::find\"]\n    a5 -->|none or expired| a6[\"12 or 5\"]\n    a5 -->|valid| a7[\"higher of that and coupon\"]\n  end",
      "evidence": ["src/Checkout.php:16", "src/Discount.php:11", "src/Discount.php:14", "src/Discount.php:19"]
    },
    {
      "kind": "facts",
      "items": [
        { "statement": "An order under 50 euros returns 0 before any coupon is looked up.", "basis": "code", "evidence": ["src/Discount.php:11"] },
        { "statement": "The cart preview uses the same percent, so it shows the new discount too.", "basis": "code", "evidence": ["src/Checkout.php:25"] }
      ]
    },
    {
      "kind": "unknowns",
      "items": [{ "statement": "Whether 50 euros is meant before or after tax. The code compares the sum as it is stored.", "blocking": false }]
    }
  ]
}
TXT
jq --slurpfile text "$tmp/text.json" '{schema, language, decision} + $text[0]' "$tmp/template.json" > "$tmp/explanation.json"
al workflow explain SHOP-1 --from "$tmp/explanation.json" --save
# A commit would move HEAD, to which the explanation is bound. Left out here, so that the pictures show the change only.
echo '/.agent-loop/explanations/' >> .git/info/exclude

# The change of SHOP-2, not committed yet.
cat > assets/cart.ts <<'TXT'
import { money } from "./money";

interface Summary {
  total: number;
  percent: number;
  due: number;
}

export function showSummary(box: HTMLElement, summary: Summary): void {
  const discount = summary.total - summary.due;
  setText(box, ".cart-total", money(summary.total));
  setText(box, ".cart-discount", discount > 0 ? `−${money(discount)} (${summary.percent} %)` : "");
  setText(box, ".cart-due", money(summary.due));
}

function setText(box: HTMLElement, selector: string, text: string): void {
  const line = box.querySelector(selector);
  if (line !== null) {
    line.textContent = text;
  }
}

export async function loadSummary(box: HTMLElement): Promise<void> {
  const answer = await fetch("/cart/summary");
  showSummary(box, await answer.json());
}
TXT
cat > assets/cart.css <<'TXT'
.cart {
  display: grid;
  gap: 0.5rem;
}

.cart-discount {
  color: #1a7f37;
}

.cart-discount:empty {
  display: none;
}

.cart-due {
  font-weight: 700;
}
TXT
sed -i 's|^      <p class="cart-total"></p>$|&\n      <p class="cart-discount"></p>\n      <p class="cart-due"></p>|' templates/cart.html
