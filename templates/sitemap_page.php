<section class="page-hero"><div class="wrap"><?= breadcrumbs() ?><h1>Sitemap</h1></div></section>
<section class="section">
    <div class="wrap" style="max-width: 1200px; width: 100%; margin: 0 auto;">
        <style>
            .sitemap-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-top: 20px; }
            .sitemap-card { background: #ffffff; padding: 25px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border: 1px solid #e6e9df; }
            .sitemap-card h2 { color: var(--forest); border-bottom: 2px solid var(--cream); padding-bottom: 10px; margin-bottom: 15px; font-size: 1.3rem; }
            .sitemap-card ul { list-style: none; padding: 0; margin: 0; }
            .sitemap-card li { margin-bottom: 8px; }
            .sitemap-card a { color: var(--ink); text-decoration: none; font-size: 0.95rem; display: block; padding: 5px 0; transition: 0.3s; }
            .sitemap-card a:hover { color: var(--earth); padding-left: 5px; }
        </style>
        
        <div class="sitemap-grid">
            <div class="sitemap-card">
                <h2>Main</h2>
                <ul><li><a href="<?= e(url('')) ?>">Home</a></li><li><a href="<?= e(url('find-landscapers/')) ?>">Find Landscapers</a></li><li><a href="<?= e(url('landscaping-services/')) ?>">Landscaping Services</a></li><li><a href="<?= e(url('explore-the-map/')) ?>">Explore the Map</a></li><li><a href="<?= e(url('landscaping-ideas/')) ?>">Landscaping Ideas</a></li><li><a href="<?= e(url('submit-listing/')) ?>">Submit a Listing</a></li><li><a href="<?= e(url('blog/')) ?>">Blog</a></li><?php foreach (pages() as $p) echo '<li><a href="' . e(url($p['slug'] . '/')) . '">' . e($p['title']) . '</a></li>'; ?></ul>
            </div>
            <div class="sitemap-card">
                <h2>Businesses</h2>
                <ul><?php foreach (businesses() as $b) echo '<li><a href="' . e(biz_url($b)) . '">' . e($b['name']) . '</a></li>'; ?></ul>
            </div>
            <div class="sitemap-card">
                <h2>Articles</h2>
                <ul><?php foreach (posts() as $p) echo '<li><a href="' . e(url('blog/' . $p['slug'] . '/')) . '">' . e($p['title']) . '</a></li>'; ?></ul>
            </div>
        </div>
    </div>
</section>
