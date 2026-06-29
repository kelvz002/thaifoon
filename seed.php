<?php

declare(strict_types=1);

require_once __DIR__ . '/admin/includes/auth.php';

if (($_SESSION['admin_role'] ?? '') !== 'super_admin') {
    render_approved_error(403);
}

$seedResults = [];
$seedError = null;
$seedComplete = false;

/**
 * Insert one known seed record only when its natural key is absent.
 * Identifiers are accepted exclusively from this local allowlist; values are bound.
 */
function thaifoon_seed_insert(PDO $connection, string $table, array $values, array $keyColumns): bool
{
    $allowedColumns = [
        'site_settings' => ['setting_key','setting_value','setting_type'],
        'pages' => ['page_key','title_en','title_ar','slug','meta_title','meta_description','meta_keywords','og_title','og_description','status'],
        'page_sections' => ['page_key','section_key','title_en','title_ar','subtitle_en','subtitle_ar','body_en','body_ar','button_text_en','button_text_ar','button_link','image','sort_order','status'],
        'menu_categories' => ['name_en','name_ar','slug','description_en','description_ar','sort_order','status'],
        'menu_items' => ['category_id','name_en','name_ar','slug','description_en','description_ar','price','image','spice_level','is_best_seller','is_chefs_pick','is_vegetarian','is_new','is_spicy','sort_order','status'],
        'branches' => ['name_en','name_ar','mall_area_en','mall_area_ar','address_en','address_ar','phone','opening_hours_en','opening_hours_ar','google_maps_link','order_link','image','sort_order','status'],
        'offers' => ['title_en','title_ar','description_en','description_ar','price','original_price','badge','valid_from','valid_to','image','order_link','sort_order','status'],
        'catering_packages' => ['title_en','title_ar','description_en','description_ar','image','sort_order','status'],
        'gallery' => ['title_en','title_ar','category','image','alt_text','sort_order','status'],
    ];

    if (!isset($allowedColumns[$table]) || $values === [] || $keyColumns === []) {
        throw new InvalidArgumentException('Unsupported seed target.');
    }

    foreach (array_keys($values) as $column) {
        if (!in_array($column, $allowedColumns[$table], true)) throw new InvalidArgumentException('Unsupported seed column.');
    }
    foreach ($keyColumns as $column) {
        if (!array_key_exists($column, $values)) throw new InvalidArgumentException('Missing seed key.');
    }

    $columns = array_keys($values);
    $insertPlaceholders = array_map(static fn(string $column): string => ':value_' . $column, $columns);
    $where = array_map(static fn(string $column): string => sprintf('`%s` <=> :key_%s', $column, $column), $keyColumns);
    $sql = sprintf(
        'INSERT INTO `%s` (`%s`) SELECT %s WHERE NOT EXISTS (SELECT 1 FROM `%s` WHERE %s)',
        $table,
        implode('`,`', $columns),
        implode(',', $insertPlaceholders),
        $table,
        implode(' AND ', $where)
    );
    $parameters = [];
    foreach ($values as $column => $value) $parameters['value_' . $column] = $value;
    foreach ($keyColumns as $column) $parameters['key_' . $column] = $values[$column];
    $statement = $connection->prepare($sql);
    $statement->execute($parameters);
    return $statement->rowCount() === 1;
}

function thaifoon_seed_group(PDO $connection, string $label, string $table, array $records, array $keys): array
{
    $inserted = 0;
    foreach ($records as $record) {
        if (thaifoon_seed_insert($connection, $table, $record, $keys)) $inserted++;
    }
    return ['label' => $label, 'inserted' => $inserted, 'skipped' => count($records) - $inserted];
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $connection = null;
    $lockAcquired = false;

    try {
        if (($_POST['confirm_seed'] ?? '') !== 'yes') {
            throw new RuntimeException('Please confirm that you understand this utility must be deleted after use.');
        }

        $connection = database();
        $lockStatement = $connection->prepare("SELECT GET_LOCK('thaifoon_sample_seed', 10)");
        $lockStatement->execute();
        $lockAcquired = (int) $lockStatement->fetchColumn() === 1;
        if (!$lockAcquired) throw new RuntimeException('The seeder is already running. Please try again shortly.');

        $connection->beginTransaction();

        $settings = [
            ['setting_key'=>'site_name','setting_value'=>'ThaiFoon by Warinda','setting_type'=>'text'],
            ['setting_key'=>'site_tagline','setting_value'=>'Fresh Thai Noodles, Made Your Way','setting_type'=>'text'],
            ['setting_key'=>'site_description','setting_value'=>'Fresh Thai noodles, bold flavors, and warm hospitality—made your way.','setting_type'=>'textarea'],
            ['setting_key'=>'contact_email','setting_value'=>'hello@thaifoon.com','setting_type'=>'email'],
            ['setting_key'=>'contact_phone','setting_value'=>'+971 4 000 0000','setting_type'=>'phone'],
            ['setting_key'=>'whatsapp_number','setting_value'=>'+971 50 000 0000','setting_type'=>'phone'],
            ['setting_key'=>'currency_code','setting_value'=>'AED','setting_type'=>'text'],
            ['setting_key'=>'currency_symbol','setting_value'=>'AED','setting_type'=>'text'],
            ['setting_key'=>'currency_decimals','setting_value'=>'2','setting_type'=>'number'],
            ['setting_key'=>'logo','setting_value'=>'assets/images/logo/thaifoon-logo.png','setting_type'=>'image'],
            ['setting_key'=>'footer_description_en','setting_value'=>'Fresh Thai noodles, bold flavors, and warm hospitality—made your way.','setting_type'=>'textarea'],
            ['setting_key'=>'footer_description_ar','setting_value'=>'نودلز تايلاندية طازجة ونكهات جريئة وضيافة دافئة على طريقتك.','setting_type'=>'textarea'],
            ['setting_key'=>'copyright_text','setting_value'=>'© ThaiFoon by Warinda. All rights reserved.','setting_type'=>'text'],
            ['setting_key'=>'maintenance_mode','setting_value'=>'0','setting_type'=>'boolean'],
        ];
        $seedResults[] = thaifoon_seed_group($connection, 'Website settings', 'site_settings', $settings, ['setting_key']);

        $pages = [
            ['home','Home','الرئيسية','home','Fresh Thai Noodles, Made Your Way | ThaiFoon','Build your perfect Thai noodle bowl with fresh ingredients and bold flavors.'],
            ['menu','Menu','القائمة','menu','ThaiFoon Menu | Fresh Thai Food','Explore Thai noodles, rice dishes, curries, appetizers, desserts, and drinks.'],
            ['noodle_bar','Noodle Bar','بار النودلز','noodle-bar','Build Your Thai Noodle Bowl | ThaiFoon','Choose your noodles, protein, sauce or soup, and spice level.'],
            ['branches','Branches','الفروع','branches','ThaiFoon Branches','Find your nearest ThaiFoon by Warinda branch.'],
            ['offers','Offers','العروض','offers','ThaiFoon Offers','Discover fresh Thai favorites and limited-time offers.'],
            ['catering','Catering','الضيافة','catering','ThaiFoon Catering','Flexible Thai catering for meetings, celebrations, and events.','inactive'],
            ['about','About Us','من نحن','about','About ThaiFoon by Warinda','Discover our story, food philosophy, and warm Thai hospitality.'],
            ['contact','Contact Us','اتصل بنا','contact','Contact ThaiFoon','Contact ThaiFoon for questions, feedback, and inquiries.'],
            ['gallery','Gallery','معرض الصور','gallery','ThaiFoon Gallery','Explore ThaiFoon food, branches, and dining moments.'],
            ['franchise','Franchise','الامتياز التجاري','franchise','ThaiFoon Franchise Opportunities','Learn about ThaiFoon franchise opportunities.'],
            ['privacy_policy','Privacy Policy','سياسة الخصوصية','privacy-policy','Privacy Policy | ThaiFoon','Read the ThaiFoon privacy policy.'],
            ['terms_conditions','Terms & Conditions','الشروط والأحكام','terms-conditions','Terms & Conditions | ThaiFoon','Read the ThaiFoon website terms and conditions.'],
            ['error_404','Page Not Found','الصفحة غير موجودة','404','Page Not Found | ThaiFoon','The page you requested could not be found.'],
        ];
        $pageRecords = array_map(static fn(array $page): array => [
            'page_key'=>$page[0],'title_en'=>$page[1],'title_ar'=>$page[2],'slug'=>$page[3],
            'meta_title'=>$page[4],'meta_description'=>$page[5],'meta_keywords'=>'ThaiFoon, Thai food, Thai noodles',
            'og_title'=>$page[4],'og_description'=>$page[5],'status'=>$page[6] ?? 'active',
        ], $pages);
        $seedResults[] = thaifoon_seed_group($connection, 'SEO metadata', 'pages', $pageRecords, ['page_key']);

        $homeSections = [
            ['hero','Fresh Thai Noodles, Made Your Way','Choose your noodles, pick your protein, add your favorite Thai sauce or soup, and enjoy bold Thai flavors freshly prepared by ThaiFoon by Warinda.','Order Now','menu.php',10],
            ['bowl_builder','Build Your ThaiFoon Bowl','Choose your noodle, protein, sauce or soup, and spice level in four easy steps.','Build Your Bowl','noodle-bar.php',20],
            ['best_sellers','Highly Recommended','Discover the dishes ThaiFoon guests return for again and again.','View Menu','menu.php',30],
            ['menu_categories','Explore Our Menu','From fresh noodles and fragrant curries to appetizers, desserts, and drinks.','Explore Menu','menu.php',40],
            ['fresh_promise','The Fresh Thai Promise','Fresh ingredients, authentic recipes, bold flavor, and warm hospitality in every order.',null,null,50],
            ['about_preview','The Thai Taste of Warinda','ThaiFoon brings Warinda’s love of Thai food into a fresh, modern fast-casual experience.','Our Story','about.php',60],
            ['branches_preview','Find ThaiFoon Near You','Visit us for freshly prepared Thai comfort food, made your way.','View Branches','branches.php',70],
            ['delivery_cta','Craving Thai? We Deliver!','Order online for delivery or pickup—fresh, fast, and delicious.','Order Now','menu.php',80],
        ];
        $homeRecords = array_map(static fn(array $section): array => [
            'page_key'=>'home','section_key'=>$section[0],'title_en'=>$section[1],'title_ar'=>null,'subtitle_en'=>null,'subtitle_ar'=>null,
            'body_en'=>$section[2],'body_ar'=>null,'button_text_en'=>$section[3],'button_text_ar'=>null,'button_link'=>$section[4],
            'image'=>null,'sort_order'=>$section[5],'status'=>'active',
        ], $homeSections);
        $seedResults[] = thaifoon_seed_group($connection, 'Homepage sections', 'page_sections', $homeRecords, ['page_key','section_key']);

        $noodleBarSections = [
            ['hero','Build Your Own Thai Noodle Bowl','Choose your noodles, select your protein, pick your sauce or soup, and finish with your perfect spice level.','Start Your Order','#noodle-builder',10],
            ['step_noodles','Noodles','Pick your favorite noodle from our fresh selection.',null,null,20],
            ['step_protein','Protein','Add your preferred protein to power your bowl.',null,null,30],
            ['step_sauce_soup','Sauce / Soup','Go bold with a stir-fried sauce or warm it up with a soup.',null,null,40],
            ['step_spice','Spice Level','Make it mild or fire it up—your call!',null,null,50],
            ['must_try','Must-Try Noodle Creations','Chef-favorite bowls and noodle dishes to try next.',null,null,60],
            ['order_cta','Ready to Build Your Bowl?','Fresh Thai Noodles, Made Your Way.','Order Now','menu.php',70],
        ];
        $noodleBarRecords = array_map(static fn(array $section): array => [
            'page_key'=>'noodle_bar','section_key'=>$section[0],'title_en'=>$section[1],'title_ar'=>null,'subtitle_en'=>null,'subtitle_ar'=>null,
            'body_en'=>$section[2],'body_ar'=>null,'button_text_en'=>$section[3],'button_text_ar'=>null,'button_link'=>$section[4],
            'image'=>null,'sort_order'=>$section[5],'status'=>'active',
        ], $noodleBarSections);
        $seedResults[] = thaifoon_seed_group($connection, 'Noodle Bar sections', 'page_sections', $noodleBarRecords, ['page_key','section_key']);

        $aboutSections = [
            ['hero','The Thai Taste of Warinda','Fresh Thai comfort food, bold flavors, and warm hospitality served in a modern fast-casual way.','Explore Our Story','#brand-story',10],
            ['brand_story','Rooted in Thai Flavor','ThaiFoon by Warinda celebrates comforting family recipes, lively street-food flavor, and the joy of sharing a freshly prepared meal.',null,null,20],
            ['philosophy','Fresh Ingredients. Bold Thai Flavors.','We balance aromatic herbs, vibrant sauces, quality ingredients, and careful preparation in every dish.',null,null,30],
            ['noodle_bar','The Noodle Bar Experience','Create your ideal bowl in four easy steps—fresh, fast, and made your way.','Build Your Bowl','noodle-bar.php',40],
            ['hospitality','Warm Thai Hospitality','Friendly service, welcoming spaces, and food prepared with care are at the heart of ThaiFoon.',null,null,50],
            ['team_photo','Inside ThaiFoon','A modern Thai dining experience made memorable by our food, stores, and team.',null,null,60],
            ['cta','Ready to Experience ThaiFoon?','Order online, visit your nearest branch, or explore our Thai Noodle Bar today.','View Menu','menu.php',70],
        ];
        $aboutRecords = array_map(static fn(array $section): array => [
            'page_key'=>'about','section_key'=>$section[0],'title_en'=>$section[1],'title_ar'=>null,'subtitle_en'=>null,'subtitle_ar'=>null,
            'body_en'=>$section[2],'body_ar'=>null,'button_text_en'=>$section[3],'button_text_ar'=>null,'button_link'=>$section[4],
            'image'=>null,'sort_order'=>$section[5],'status'=>'active',
        ], $aboutSections);
        $seedResults[] = thaifoon_seed_group($connection, 'About sections', 'page_sections', $aboutRecords, ['page_key','section_key']);

        $categories = [
            ['Highly Recommended','الأكثر توصية','highly-recommended',20], ['Rice Dishes','أطباق الأرز','rice-dishes',30],
            ['ThaiFoon Specials','أطباق تايفون الخاصة','thaifoon-specials',40], ['Healthy Bites','خيارات صحية','healthy-bites',50],
            ['Appetizers','المقبلات','appetizers',60], ['Desserts','الحلويات','desserts',80], ['Drinks','المشروبات','drinks',90],
        ];
        $categoryRecords = array_map(static fn(array $category): array => ['name_en'=>$category[0],'name_ar'=>$category[1],'slug'=>$category[2],'description_en'=>null,'description_ar'=>null,'sort_order'=>$category[3],'status'=>'active'], $categories);
        $seedResults[] = thaifoon_seed_group($connection, 'Required menu categories', 'menu_categories', $categoryRecords, ['slug']);

        $categoryStatement = $connection->prepare('SELECT id, slug FROM menu_categories WHERE slug IN (?,?,?,?,?,?,?)');
        $categoryStatement->execute(array_column($categories, 2));
        $categoryIds = [];
        foreach ($categoryStatement->fetchAll() as $category) $categoryIds[$category['slug']] = (int) $category['id'];

        $menuItems = [
            ['highly-recommended','Pad Thai Shrimp','باد تاي بالروبيان','pad-thai-shrimp','Classic rice noodles with shrimp, egg, tamarind, bean sprouts, and crushed peanuts.',42,'mild',1,0,0,0,0],
            ['highly-recommended','Tom Yum Soup','شوربة توم يام','tom-yum-soup','Hot and sour Thai soup with lemongrass, lime leaf, mushrooms, and chili.',34,'hot',1,0,0,0,1],
            ['highly-recommended','Laksa Soup with Chicken and Tofu','شوربة لاكسا بالدجاج والتوفو','laksa-soup-chicken-tofu','Creamy coconut curry noodle soup with chicken, tofu, herbs, and lime.',42,'medium',1,1,0,0,1],
            ['thaifoon-specials','Crying Tiger BBQ Beef with Egg and Rice','لحم كراينغ تايغر المشوي مع البيض والأرز','crying-tiger-bbq-beef-egg-rice','Chargrilled marinated beef served with jasmine rice, fried egg, and Thai dipping sauce.',48,'medium',0,1,0,0,1],
            ['rice-dishes','Chili Basil Minced Chicken with Rice and Fried Egg','دجاج مفروم بالريحان والفلفل مع الأرز والبيض المقلي','chili-basil-chicken-rice-fried-egg','Wok-fried minced chicken with Thai basil and chili, served with rice and fried egg.',39,'hot',1,0,0,0,1],
            ['thaifoon-specials','Green Curry with Rice','كاري أخضر مع الأرز','green-curry-with-rice','Fragrant green curry with coconut milk, vegetables, Thai basil, and jasmine rice.',39,'medium',0,0,0,0,1],
            ['rice-dishes','Thai Fried Rice','أرز مقلي تايلاندي','thai-fried-rice','Thai-style wok-fried jasmine rice with egg, vegetables, herbs, and lime.',32,'none',0,0,0,0,0],
            ['desserts','Mango Sticky Rice','أرز لزج بالمانجو','mango-sticky-rice','Sweet coconut sticky rice served with ripe mango.',26,'none',1,0,1,0,0],
            ['drinks','Thai Milk Tea','شاي حليب تايلاندي','thai-milk-tea','Rich Thai tea poured over ice with creamy milk.',18,'none',1,0,1,0,0],
            ['appetizers','Vegetarian Spring Roll','سبرنغ رول نباتي','vegetarian-spring-roll','Crispy vegetable spring rolls served with sweet chili sauce.',24,'none',0,0,1,0,0],
            ['appetizers','Satay Skewers Chicken','أسياخ ساتاي الدجاج','satay-skewers-chicken','Grilled marinated chicken skewers with peanut sauce.',30,'mild',0,1,0,0,0],
            ['healthy-bites','Papaya Salad','سلطة البابايا','papaya-salad','Fresh green papaya salad with lime, tomato, green beans, and peanuts.',28,'hot',0,0,1,1,1],
        ];
        $menuRecords = [];
        foreach ($menuItems as $index => $item) {
            if (!isset($categoryIds[$item[0]])) throw new RuntimeException('A required menu category is unavailable.');
            $menuRecords[] = ['category_id'=>$categoryIds[$item[0]],'name_en'=>$item[1],'name_ar'=>$item[2],'slug'=>$item[3],
                'description_en'=>$item[4],'description_ar'=>null,'price'=>number_format((float)$item[5],3,'.',''),'image'=>null,
                'spice_level'=>$item[6],'is_best_seller'=>$item[7],'is_chefs_pick'=>$item[8],'is_vegetarian'=>$item[9],
                'is_new'=>$item[10],'is_spicy'=>$item[11],'sort_order'=>($index+1)*10,'status'=>'active'];
        }
        $seedResults[] = thaifoon_seed_group($connection, 'Menu items', 'menu_items', $menuRecords, ['slug']);

        $branches = [
            ['ThaiFoon by Warinda — Silicon Central Mall','تايفون من واريندا — سيليكون سنترال مول','Silicon Central Mall','سيليكون سنترال مول','Dubai Silicon Oasis, Dubai, UAE','واحة دبي للسيليكون، دبي، الإمارات','+971 4 000 0001','Daily, 10:00 AM – 12:00 AM','يومياً، 10:00 صباحاً – 12:00 منتصف الليل',10],
            ['ThaiFoon by Warinda — Ibn Battuta Mall','تايفون من واريندا — ابن بطوطة مول','Ibn Battuta Mall','ابن بطوطة مول','Jebel Ali Village, Dubai, UAE','قرية جبل علي، دبي، الإمارات','+971 4 000 0002','Daily, 10:00 AM – 12:00 AM','يومياً، 10:00 صباحاً – 12:00 منتصف الليل',20],
            ['ThaiFoon by Warinda — Al Wahda Mall','تايفون من واريندا — الوحدة مول','Al Wahda Mall','الوحدة مول','Al Nahyan, Abu Dhabi, UAE','آل نهيان، أبوظبي، الإمارات','+971 2 000 0003','Daily, 10:00 AM – 12:00 AM','يومياً، 10:00 صباحاً – 12:00 منتصف الليل',30],
        ];
        $branchRecords = array_map(static fn(array $branch): array => ['name_en'=>$branch[0],'name_ar'=>$branch[1],'mall_area_en'=>$branch[2],'mall_area_ar'=>$branch[3],
            'address_en'=>$branch[4],'address_ar'=>$branch[5],'phone'=>$branch[6],'opening_hours_en'=>$branch[7],'opening_hours_ar'=>$branch[8],
            'google_maps_link'=>null,'order_link'=>null,'image'=>null,'sort_order'=>$branch[9],'status'=>'active'], $branches);
        $seedResults[] = thaifoon_seed_group($connection, 'Branches', 'branches', $branchRecords, ['name_en']);

        $offers = [
            ['ThaiFoon Lunch Favorite','وجبة غداء تايفون المفضلة','Choose a selected main dish with Thai Milk Tea.',49,59,'Lunch Deal',10],
            ['Noodle Bowl Combo','وجبة طبق النودلز','Build a noodle bowl and add a vegetarian spring roll.',55,65,'Great Value',20],
            ['Mango Sweet Finish','نهاية حلوة بالمانجو','Add Mango Sticky Rice to any two main dishes at a special price.',20,26,'Sweet Deal',30],
        ];
        $offerRecords = array_map(static fn(array $offer): array => ['title_en'=>$offer[0],'title_ar'=>$offer[1],'description_en'=>$offer[2],'description_ar'=>null,
            'price'=>number_format((float)$offer[3],3,'.',''),'original_price'=>number_format((float)$offer[4],3,'.',''),'badge'=>$offer[5],
            'valid_from'=>null,'valid_to'=>null,'image'=>null,'order_link'=>null,'sort_order'=>$offer[6],'status'=>'active'], $offers);
        $seedResults[] = thaifoon_seed_group($connection, 'Offers', 'offers', $offerRecords, ['title_en']);

        $packages = [
            ['Office Lunch','غداء المكتب','A convenient selection of ThaiFoon favorites for team lunches and meetings.',10],
            ['Celebration Table','مائدة الاحتفال','A generous mix of mains, appetizers, rice, noodles, and desserts for celebrations.',20],
            ['Custom Event Package','باقة فعالية مخصصة','A flexible package tailored to your guest count, venue, and menu preferences.',30],
        ];
        $packageRecords = array_map(static fn(array $package): array => ['title_en'=>$package[0],'title_ar'=>$package[1],'description_en'=>$package[2],'description_ar'=>null,'image'=>null,'sort_order'=>$package[3],'status'=>'active'], $packages);
        $seedResults[] = thaifoon_seed_group($connection, 'Catering packages', 'catering_packages', $packageRecords, ['title_en']);

        $gallery = [
            ['ThaiFoon Food Placeholder','food','Fresh ThaiFoon dish placeholder'], ['ThaiFoon Branch Placeholder','branches','ThaiFoon branch placeholder'],
            ['Noodle Bar Placeholder','noodle_bar','Build-your-own Noodle Bar placeholder'], ['Thai Drinks Placeholder','drinks','Thai drinks placeholder'],
            ['Thai Desserts Placeholder','desserts','Thai desserts placeholder'], ['ThaiFoon Catering Placeholder','catering','ThaiFoon catering placeholder'],
        ];
        $galleryRecords = array_map(static fn(array $item, int $index): array => ['title_en'=>$item[0],'title_ar'=>null,'category'=>$item[1],
            'image'=>'assets/images/logo/thaifoon-logo.png','alt_text'=>$item[2],'sort_order'=>($index+1)*10,'status'=>'active'], $gallery, array_keys($gallery));
        $seedResults[] = thaifoon_seed_group($connection, 'Gallery placeholders', 'gallery', $galleryRecords, ['title_en','category']);

        $connection->commit();
        $seedComplete = true;
    } catch (Throwable $exception) {
        if ($connection instanceof PDO && $connection->inTransaction()) $connection->rollBack();
        error_log('ThaiFoon sample seed failed: ' . $exception->getMessage());
        $seedError = !($exception instanceof PDOException) && $exception instanceof RuntimeException
            ? $exception->getMessage()
            : 'Sample data could not be created. Check the server error log and database schema.';
    } finally {
        if ($connection instanceof PDO && $lockAcquired) {
            try {
                $release = $connection->prepare("SELECT RELEASE_LOCK('thaifoon_sample_seed')");
                $release->execute();
            } catch (Throwable $exception) {
                error_log('ThaiFoon seed lock release failed: ' . $exception->getMessage());
            }
        }
    }
}

$insertedTotal = array_sum(array_column($seedResults, 'inserted'));
$skippedTotal = array_sum(array_column($seedResults, 'skipped'));
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sample Data Seeder | <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(admin_url('assets/css/admin.css')) ?>">
</head>
<body class="admin-login-page">
<main class="admin-login-shell">
    <section class="admin-login-card" aria-labelledby="seed-title">
        <a class="admin-login-logo" href="<?= e(admin_url('index.php')) ?>"><img src="<?= e(asset('images/logo/thaifoon-logo.png')) ?>" alt="ThaiFoon by Warinda"></a>
        <div class="admin-login-heading"><span class="admin-kicker">Super Admin utility</span><h1 id="seed-title">Sample Data Seeder</h1><p>Creates missing sample content without replacing existing records.</p></div>
        <div class="admin-alert admin-alert-error" role="alert"><strong>Security warning:</strong> Delete <code>seed.php</code> from the server immediately after successful use.</div>
        <?php if ($seedError): ?><div class="admin-alert admin-alert-error" role="alert"><?= e($seedError) ?></div><?php endif; ?>
        <?php if ($seedComplete): ?>
            <div class="admin-alert admin-alert-success" role="status">Seeder completed successfully: <?= number_format($insertedTotal) ?> records added and <?= number_format($skippedTotal) ?> existing records safely skipped.</div>
            <ul><?php foreach ($seedResults as $result): ?><li><strong><?= e($result['label']) ?>:</strong> <?= number_format($result['inserted']) ?> added, <?= number_format($result['skipped']) ?> skipped.</li><?php endforeach; ?></ul>
            <a class="admin-button admin-login-submit" href="<?= e(admin_url('index.php')) ?>">Return to Dashboard</a>
        <?php else: ?>
            <form method="post" action="<?= e(url('seed.php')) ?>" data-confirm="Seed missing ThaiFoon sample data now?">
                <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                <label><input type="checkbox" name="confirm_seed" value="yes" required> I understand that <code>seed.php</code> must be deleted immediately after use.</label>
                <button class="admin-button admin-login-submit" type="submit">Seed Missing Sample Data</button>
            </form>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
