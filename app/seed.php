<?php
declare(strict_types=1);

/** Starting catalogue, taken from instagram.com/mrida_arts. Runs once, on an empty database. */
function seed(PDO $pdo): void
{
    $add = function (string $table, array $d) use ($pdo): int {
        $c = array_keys($d);
        $pdo->prepare("INSERT INTO `$table` (`" . implode('`,`', $c) . '`) VALUES (' . implode(',', array_fill(0, count($c), '?')) . ')')->execute(array_values($d));
        return (int) $pdo->lastInsertId();
    };
    $now = date('Y-m-d H:i:s');
    $pdo->beginTransaction();

    $categories = [];
    foreach ([
        ['parandi', 'Parandi', 'Long festive pieces to braid in or tie on'],
        ['hair-ties', 'Braided hair ties', 'Slip on over a ponytail or bun'],
        ['clips-brooches', 'Clips & brooches', 'Clip in for instant colour'],
        ['kids', 'For little ones', 'Small, light and made for tiny ponytails'],
        ['more-handmade', 'More handmade', 'Hairbands, phone slings and other finds'],
    ] as $i => [$slug, $name, $blurb]) {
        $categories[$slug] = $add('categories', ['slug' => $slug, 'name' => $name, 'blurb' => $blurb, 'sort' => $i]);
    }

    $care = "- Handmade, so small differences in colour and length are normal\n- Keep dry and store flat or hanging\n- Spot clean only";

    // slug, category, name, price, featured, number of photos, colours, short, description, details, options [name => photo number]
    $items = [
        ['royal-parandi', 'parandi', 'Royal Parandi', 1499, 1, 5, 'multicolour',
            'Vibrant threads, golden bells and tassels on an easy hair tie',
            "Our most festive piece. Braids in jewel colours are finished with golden bells, mirror-style buttons, pom-poms and full tassels, all on a hair tie you simply slip over your ponytail.\n\nLovely for Navratri, weddings and gifting to a sister, bhabhi or friend.",
            "- Braided cotton-look threads\n- Golden bells, pom-poms and tassels\n- Elastic hair tie at the top", []],
        ['mom-daughter-set', 'parandi', 'Mom & Daughter Twinning Set', 1799, 1, 5, 'multicolour,pink',
            'Two matching pieces, one long and one small',
            "Twin with your Mumma this festive season. The set has one long braided piece for mom and a shorter one for her little girl, made from the same threads, buttons and charms.\n\nMade for Navratri, garba nights, family functions and gifting.",
            "- Set of 2: one long, one short\n- Braided threads with buttons and small charms\n- Elastic hair ties at the top", []],
        ['rang-raas-brooch', 'clips-brooches', 'Rang-Raas Hair Brooch', 899, 1, 4, 'multicolour',
            'A row of bright flowers with fine falling chains',
            "Rang-Raas, where colours meet celebration. A bar of tiny colourful flowers holds a curtain of fine chains, coins and little bells that move when you do.\n\nWear it over open hair or above a braid for garba night.",
            "- Clip-in brooch\n- Silver-tone chains with coins and small bells\n- Coloured flower details", []],
        ['ghungroo-braid-tie', 'hair-ties', 'Ghungroo Braid Hair Tie', 849, 1, 7, 'multicolour,blue,orange,red,pink,purple,white,black',
            'Six long braids in one shade family, ending in golden bells',
            "Six long braids in shades that melt into each other, dotted with golden discs and finished with a bell on every strand. Slip it over a ponytail and let the colour do the rest.",
            "- Six braided strands\n- Golden discs and ghungroo bells\n- Elastic hair tie at the top",
            ['Rainbow' => 1, 'Blue shades' => 2, 'Red & orange' => 3, 'Pink shades' => 4, 'Purple shades' => 5, 'White' => 6, 'Black' => 7]],
        ['orange-pink-parandi', 'parandi', 'Orange Pink Fan Parandi', 1299, 1, 6, 'orange,pink,yellow',
            'Hand-braided cord with fan tassels and pearl drops',
            "Tradition with a twist. A long hand-braided cord ends in two fan tassels, one orange and one rani pink, with pearl strings and marigold pom-poms.\n\nWrap it around a bun, tie it to a ponytail or plait it through a long braid.",
            "- One long braided cord with two fan tassels\n- Pearl-look strings and pom-poms\n- Can be worn with a bun, ponytail or braid", []],
        ['gulabi-rang-hairband', 'more-handmade', 'Gulabi Rang Braid Hairband', 999, 1, 5, 'multicolour,pink,purple',
            'A hairband with long braids that fall through your hair',
            "Put on the hairband and you are done: colourful braids with pearls, shells and tassels fall all the way down your hair. No clipping, no plaiting.\n\nMade for holidays, festivals and photos.",
            "- Thread-wrapped hairband\n- Long braids with pearl-look beads and shells\n- Tassel ends", []],
        ['shell-tassel-hair-tie', 'hair-ties', 'Shell & Coin Tassel Hair Tie', 699, 1, 6, 'pink,yellow,blue,multicolour',
            'Fine braids with shells, golden coins and tiny flowers',
            "Not just a hair tie, a whole vibe. Lots of fine braids carry golden coins, tiny flowers and cowrie shells, so an ordinary ponytail looks styled in one step.",
            "- Fine braided strands\n- Cowrie shells, golden coins and flower beads\n- Elastic hair tie at the top",
            ['Pink' => 2, 'Yellow' => 2, 'Navy blue' => 3, 'Multicolour' => 4]],
        ['candy-braid-clip', 'clips-brooches', 'Candy Braid Clip', 599, 1, 6, 'green,pink,blue,orange',
            'Two slim braids with shells and fluffy tassels, on a clip',
            "You can't choose just one colour. Each clip holds two slim braids of different lengths with cowrie shells and full tassels.\n\nLightweight, reusable and easy to style: clip one in, or mix two colours.",
            "- One clip with two braids\n- Cowrie shells and tassel ends\n- Lightweight and reusable",
            ['Green & yellow' => 2, 'Candy pink' => 3, 'Teal & white' => 4, 'Orange' => 5]],
        ['twinkle-bow-clip', 'kids', 'Twinkle Bow Braid Clip', 549, 1, 6, 'yellow,pink,green,red,blue',
            'A little bow with three short braids, made for tiny smiles',
            "Made for little girls who love colour. A thread bow with golden trim sits above three short braids with tassel ends.\n\nSmall in size, big on charm, and a sweet little gift.",
            "- One bow clip with three short braids\n- Golden trim\n- Lightweight and comfortable",
            ['Yellow & pink' => 2, 'Green' => 3, 'Maroon' => 4, 'Blue' => 5]],
        ['pearl-bow-long-braid', 'clips-brooches', 'Pearl Bow Long Braid Clip', 699, 0, 4, 'green,purple,blue,pink,yellow',
            'A thread bow with two long pearl-dotted braids',
            "An easy way to finish an outfit. A thread bow clips in at the crown and two long braids fall below it, dotted with pearls and finished with shells and tassels.",
            "- One bow clip with two long braids\n- Pearl-look beads and cowrie shells\n- Tassel ends",
            ['Green & magenta' => 1, 'Purple' => 1, 'Mint' => 2, 'Navy & pink' => 2, 'Magenta & yellow' => 2]],
        ['doll-charm-tie', 'hair-ties', 'Festive Doll Charm Hair Tie', 1099, 0, 2, 'multicolour',
            'Rainbow braids with a little doll, pom-poms and shells',
            "Every strand has its own surprise: a tiny doll in a red skirt, pom-poms, shells, buttons and tassels at the end of long rainbow braids. No two are exactly alike.",
            "- Long rainbow braids\n- Handmade doll charm, pom-poms and shells\n- Elastic hair tie at the top", []],
        ['shell-cluster-tie', 'hair-ties', 'Shell Cluster Braid Tie', 749, 0, 2, 'white,red',
            'Cream and rust braids, each ending in a bunch of shells',
            "A quieter boho piece. Cream, rust and gold threads are braided together and every strand ends in a cluster of cowrie shells.\n\nGoes with whites, denims and block prints.",
            "- Braided cream, rust and gold threads\n- Clusters of cowrie shells\n- Elastic hair tie at the top", []],
        ['coin-shell-braid-tie', 'hair-ties', 'Coin & Shell Braid Tie', 649, 0, 4, 'multicolour,red,orange,yellow',
            'Three chunky braids with coins, pearls and painted shells',
            "Three chunky braids in mixed colours with silver-tone coins, pearls and brightly painted shells. A Navratri favourite that works just as well with jeans.",
            "- Three chunky braids\n- Silver-tone coins, pearl-look beads and painted shells\n- Elastic hair tie at the top. Colours are mixed, so tell us your favourites in the note", []],
        ['rainbow-shell-strands', 'clips-brooches', 'Rainbow Shell Strands', 899, 0, 1, 'multicolour',
            'Long braided strands with shells all the way down',
            "Your hair becomes the prettiest part of the outfit. Long, slim braids in different colours are dotted with cowrie shells from top to tassel.",
            "- Long braided strands in mixed colours\n- Cowrie shells along the length\n- Tassel ends", []],
        ['candy-shade-ponytail-tie', 'hair-ties', 'Candy Shade Ponytail Tie', 599, 0, 2, 'yellow,pink,multicolour,green,orange',
            'Short, soft braids in happy shades',
            "Soft, short braids in shades that go together, for school runs, coffee dates and everything between. Sized for a mid or high ponytail.",
            "- Short braided strands with tassel ends\n- Elastic hair tie at the top\n- Custom shades available",
            ['Lemon & mint' => 1, 'Pink shades' => 1, 'Jewel mix' => 1, 'Aqua & lilac' => 1, 'Sunset' => 2]],
        ['mini-kids-braid-tie', 'kids', 'Mini Braid Tie for Kids', 500, 0, 1, 'orange,green,yellow,pink',
            'Three little braids for a little ponytail',
            "Kids' outfits deserve the right hair accessory too. Three soft braids with tassel ends on a small, comfortable hair tie.",
            "- Three short braids\n- Golden trim\n- Elastic hair tie at the top",
            ['Orange, green & yellow' => 1, 'Pink shades' => 1]],
        ['pearl-bow-mini-clip', 'kids', 'Pearl Bow Mini Clip', 550, 0, 1, 'purple,white',
            'A lavender bow with a pearl, short braids and shells',
            "A soft lavender thread bow with a pearl at its centre, two short braids and cowrie shells above the tassels. Other colours can be made to order.",
            "- One bow clip with two short braids\n- Pearl-look bead and cowrie shells\n- Other colours on request", []],
        ['mobile-sling', 'more-handmade', 'Handmade Mobile Sling', 799, 0, 1, 'pink,white',
            'Carry your phone hands-free, with a little glam',
            "Because your phone deserves a little glam too. A braided sling with charms and a tassel that keeps your phone close and your hands free.\n\nLightweight, comfortable and a lovely gift.",
            "- Braided crossbody phone sling\n- Charms and tassel\n- Custom colours available. Tell us your phone model in the note", []],
    ];

    foreach ($items as $n => [$slug, $cat, $name, $price, $featured, $photos, $colours, $short, $desc, $details, $options]) {
        $id = $add('products', ['slug' => $slug, 'category_id' => $categories[$cat], 'name' => $name, 'short' => $short, 'description' => $desc,
            'details' => "$details\n$care", 'price' => $price, 'colours' => $colours, 'featured' => $featured, 'sort' => $n, 'created_at' => $now, 'updated_at' => $now]);
        $imageIds = [];
        for ($i = 1; $i <= $photos; $i++) {
            $imageIds[$i] = $add('product_images', ['product_id' => $id, 'path' => "assets/products/$slug-$i", 'sort' => $i]);
        }
        $s = 0;
        foreach ($options as $option => $photo) {
            $add('variants', ['product_id' => $id, 'name' => $option, 'image_id' => $imageIds[$photo], 'sort' => $s++]);
        }
    }

    foreach ([
        'shop_name' => 'Mrida Arts',
        'whatsapp' => '7357349379',
        'instagram' => 'mrida_arts',
        'notify_email' => '',
        'announcement' => 'Handmade to order. Ready to ship in 10–15 days.',
        'hero_title' => 'Handmade braids, bells and shells for your hair',
        'hero_text' => 'Parandis, braided ties and clips made one at a time. Pick a colour, or ask us to make yours.',
        'hero_image' => 'assets/products/orange-pink-parandi-2',
        'lead_time' => '10–15 days',
        'shipping_fee' => '',
        'free_shipping_over' => '',
        'page_about' => "Mrida Arts is a small handmade business. Every braid, knot and pearl is put together by hand, from choosing the colours to packing the box.\n\nWe have delivered more than 4,500 handmade products so far, and share new pieces and behind-the-scenes videos with 25,000 followers on Instagram.\n\n# Custom colours\n\nMost pieces can be made in the colours you want. Add a note when you order, or send us a photo of your outfit on WhatsApp.",
        'page_shipping' => "# When will my order ship?\n\nEverything is made to order, so please allow 10–15 days before your parcel ships. If you need it for a particular date, message us on WhatsApp before ordering and we will tell you honestly whether we can make it.\n\n# How do I pay?\n\nPlace your order on this website, then send it to us on WhatsApp. We reply with a payment QR code. Your order shows \"Payment pending\" until we have received the payment, and we start making it after that.\n\n# How do I follow my order?\n\nOpen Track order and enter your order number and phone number.",
        'page_returns' => "Each piece is made by hand for you, so please check the colour and quantity in your bag before you order.\n\nIf something arrives damaged or is not what you ordered, message us on WhatsApp with your order number and a few photos as soon as you can, and we will help.\n\nTo change or cancel an order, message us before we start making it.",
        'page_privacy' => "When you order, we ask for your name, phone number, address and, if you like, your email. We use them to make, deliver and talk to you about your order, and we share your address with the courier.\n\nWe do not take card or bank details on this website. Payment is made separately, by QR code.\n\nThis website uses one cookie, to remember your bag. To have your details corrected or deleted, message us on WhatsApp.",
        'installed' => $now,
    ] as $k => $v) {
        $pdo->prepare('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = v')->execute([$k, $v]);
    }
    $pdo->commit();
}
