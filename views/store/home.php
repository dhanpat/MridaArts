<section class="hero">
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <h1><?= e(setting('hero_title')) ?></h1>
      <p><?= e(setting('hero_text')) ?></p>
      <div class="row">
        <a class="btn light" href="/shop">Shop all pieces</a>
        <a class="btn ghost-light" href="<?= e(shop_whatsapp('Hi Mrida Arts! I would like a piece in custom colours.')) ?>" target="_blank" rel="noopener">Ask for custom colours</a>
      </div>
    </div>
    <?php partial('store/_strands') ?>
    <div class="hero-photo"><img src="<?= e(img(setting('hero_image'), 1200)) ?>" alt="Handmade Mrida Arts piece" width="1080" height="1440" fetchpriority="high"></div>
  </div>
</section>

<ul class="facts wrap">
  <li><b>4,500+</b> handmade pieces delivered</li>
  <li><b>Custom colours</b> on most pieces</li>
  <li><b><?= e(setting('lead_time')) ?></b> to make your order</li>
</ul>

<section class="wrap block">
  <h2>Find your kind of piece</h2>
  <div class="cats">
    <?php foreach ($categories as $c): ?>
    <a class="cat" href="/shop/<?= e($c['slug']) ?>"><img src="<?= e(img($c['image'])) ?>" alt="" loading="lazy" width="560" height="747"><span><b><?= e($c['name']) ?></b><small><?= e($c['blurb']) ?></small></span></a>
    <?php endforeach ?>
  </div>
</section>

<section class="wrap block">
  <div class="head"><h2>Favourites right now</h2><a href="/shop">See all pieces</a></div>
  <div class="grid"><?php foreach ($featured as $p) partial('store/_card', ['p' => $p]) ?></div>
</section>

<section class="wrap block">
  <h2>Start with a colour</h2>
  <div class="shades">
    <?php foreach (COLOURS as $name => $css): ?><a href="/shop?colour=<?= $name ?>"><i style="background:<?= $css ?>"></i><?= ucfirst($name) ?></a><?php endforeach ?>
  </div>
</section>

<section class="custom">
  <div class="wrap custom-grid">
    <img src="/assets/products/candy-shade-ponytail-tie-1-1200.webp" alt="Four braided hair ties in different colour mixes" loading="lazy" width="1080" height="1440">
    <div>
      <h2>Matching an outfit? We’ll make your colours</h2>
      <p>Send a photo of your lehenga, kurta or your little one’s dress. We’ll suggest threads that go with it and tell you the price before we begin.</p>
      <a class="btn" href="<?= e(shop_whatsapp('Hi Mrida Arts! I want a piece to match my outfit. Here is a photo:')) ?>" target="_blank" rel="noopener"><?php partial('store/_wa') ?> Send your outfit photo</a>
    </div>
  </div>
</section>

<section class="wrap block">
  <h2>How ordering works</h2>
  <ol class="steps">
    <li><h3>Place your order here</h3><p>Add pieces to your bag and tell us where to send them. You get an order number straight away.</p></li>
    <li><h3>Pay by QR on WhatsApp</h3><p>Send the order to us with one tap. We reply with a payment QR code.</p></li>
    <li><h3>We make it and post it</h3><p>Your piece is made by hand, then shipped. Follow it any time with your order number.</p></li>
  </ol>
</section>
