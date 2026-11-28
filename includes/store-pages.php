<?php

if (defined('STORE_PAGES_LOADED')) {
    return;
}

define('STORE_PAGES_LOADED', true);

function storefrontBasePath(): string
{
    return '/shop-project';
}

function storefrontUrlLooksUnusable(string $url): bool
{
    $url = trim($url);

    if ($url === '' || $url === '#' || str_starts_with(strtolower($url), 'javascript:')) {
        return true;
    }

    $lower = strtolower($url);

    if (str_contains($lower, 'localhost') || str_contains($lower, '127.0.0.1')) {
        return true;
    }

    $path = (string) (parse_url($url, PHP_URL_PATH) ?? '');
    $path = rtrim($path, '/');

    if ($path === '/shop-project' || $path === '/shop-project/index.php' || $path === '') {
        $host = (string) (parse_url($url, PHP_URL_HOST) ?? '');
        $query = (string) (parse_url($url, PHP_URL_QUERY) ?? '');
        $fragment = (string) (parse_url($url, PHP_URL_FRAGMENT) ?? '');

        if ($query === '' && $fragment === '' && ($host === '' || str_contains(strtolower($host), 'localhost'))) {
            return true;
        }
    }

    return false;
}

function storePageDocuments(): array
{
    $base = storefrontBasePath();

    return [
        'about' => [
            'slug' => 'about',
            'crumb' => 'درباره ما',
            'title' => 'درباره LUMÉRA',
            'seo_title' => 'درباره LUMÉRA | فروشگاه محصولات آرایشی و مراقبت پوست',
            'description' => 'LUMÉRA فروشگاه انتخاب محصولات آرایشی و مراقبت پوست است؛ با تمرکز بر کیفیت، شفافیت ترکیبات و تجربه‌ای آرام از خرید آنلاین.',
            'eyebrow' => 'LUMÉRA',
            'lead' => 'مراقبت از پوست و آرایش، برای ما انتخاب روزانه است نه ویترین فصلی. LUMÉRA جایی است برای کسانی که می‌خواهند محصول را بشناسند، بافت و کاربردش را بفهمند و با خیال جمع سفارش بدهند.',
            'sections' => [
                [
                    'heading' => 'نگاه ما به زیبایی',
                    'paragraphs' => [
                        'برندهایی که در LUMÉRA گرد می‌آیند باید از یک آزمون ساده عبور کنند: آیا این محصول به اندازه ظاهرش، در استفاده روزمره قابل‌اعتماد است؟ ما به‌جای انباشتن قفسه، مجموعه‌ای گزیده از مراقبت پوست، آرایش و روتین روزانه را کنار هم می‌چینیم تا انتخاب کوتاه‌تر، دقیق‌تر و آرام‌تر باشد.',
                        'لوکس بودن در نظر ما یعنی دقت در جزئیات؛ از توضیح ترکیبات و نحوه استفاده روی صفحه محصول تا بسته‌بندی سالم هنگام ارسال. هدف این نیست که فروشگاه شلوغ به‌نظر برسد؛ هدف این است که هر سفارش، حس یک انتخاب شخصی را منتقل کند.',
                    ],
                ],
                [
                    'heading' => 'آنچه در فروشگاه می‌یابید',
                    'paragraphs' => [
                        'کاتالوگ LUMÉRA حول مراقبت پوست، پاکسازی، رطوبت‌رسانی، محافظت روزانه و آرایشی بنا شده که با پوست واقعی سازگار باشد؛ نه محصولاتی که فقط در عکس جلوه دارند. دسته‌بندی‌ها طوری چیده شده‌اند که بتوانید از روتین صبح تا تکمیل آرایش، مسیر مشخصی را دنبال کنید.',
                        'اگر هنوز با برند آشنا نیستید، از صفحه دسته‌بندی‌ها شروع کنید یا با جستجو، محصول موردنظر را پیدا کنید. جزئیات هر کالا، از ویژگی‌ها تا نظرات خریداران، برای تصمیم‌گیری آگاهانه کنار هم آمده است.',
                    ],
                ],
                [
                    'heading' => 'تعهد فروشگاه',
                    'paragraphs' => [
                        'شفافیت قیمت، توضیح مشخصات و پاسخ‌گویی پس از خرید، بخش جدانشدنی هویت LUMÉRA است. اگر پرسشی درباره سازگاری محصول، موجودی یا وضعیت سفارش دارید، صفحه تماس در دسترس است و پیام‌ها در پنل فروشگاه ثبت می‌شوند.',
                        'اطلاعات حقوقی، نشانی و راه‌های ارتباطی فروشگاه از تنظیمات مدیریت خوانده می‌شود تا با به‌روزرسانی پنل، همین صفحات نیز هماهنگ بمانند. مجوزها و شناسه‌های رسمی، به‌محض نهایی شدن، در بخش مربوط درج خواهند شد.',
                    ],
                ],
            ],
            'related' => [
                ['label' => 'کاتالوگ محصولات', 'url' => $base . '/products.php'],
                ['label' => 'دسته‌بندی‌ها', 'url' => $base . '/categories.php'],
                ['label' => 'تماس با ما', 'url' => $base . '/contact.php'],
                ['label' => 'راهنمای خرید', 'url' => $base . '/guide.php'],
            ],
        ],
        'contact' => [
            'slug' => 'contact',
            'crumb' => 'تماس با ما',
            'title' => 'تماس با LUMÉRA',
            'seo_title' => 'تماس با ما | LUMÉRA',
            'description' => 'برای پرسش درباره محصولات، سفارش یا همکاری با فروشگاه LUMÉRA از فرم تماس یا راه‌های ارتباطی درج‌شده در همین صفحه استفاده کنید.',
            'eyebrow' => 'ارتباط',
            'lead' => 'اگر درباره روتین پوست، موجودی کالا، وضعیت سفارش یا همکاری تجاری پرسشی دارید، پیام خود را از همین صفحه بفرستید. پاسخ‌ها از طریق ایمیل ثبت‌شده پیگیری می‌شوند.',
            'sections' => [
                [
                    'heading' => 'چه زمانی با ما بنویسید',
                    'paragraphs' => [
                        'پیش از ارسال پیام، صفحه محصول و راهنمای خرید را مرور کنید؛ بسیاری از جزئیات کاربرد و شرایط سفارش همان‌جا آمده است. اگر پاسخ پیدا نشد، فرم زیر را با شرح دقیق موضوع پر کنید تا پیگیری سریع‌تر انجام شود.',
                        'برای پیگیری سفارش، ذکر شماره سفارش در متن پیام کمک می‌کند. پرسش‌های مربوط به حساسیت پوستی را با توضیح نوع پوست و محصول مدنظر مطرح کنید؛ توصیه نهایی پزشکی جایگزین نمی‌شود و در صورت نیاز باید با متخصص مشورت شود.',
                    ],
                ],
            ],
            'related' => [
                ['label' => 'راهنمای خرید', 'url' => $base . '/guide.php'],
                ['label' => 'ارسال و تحویل', 'url' => $base . '/shipping.php'],
                ['label' => 'قوانین فروشگاه', 'url' => $base . '/terms.php'],
            ],
        ],
        'terms' => [
            'slug' => 'terms',
            'crumb' => 'قوانین و مقررات',
            'title' => 'قوانین و مقررات فروشگاه',
            'seo_title' => 'قوانین و مقررات | LUMÉRA',
            'description' => 'شرایط استفاده از فروشگاه اینترنتی LUMÉRA، ثبت سفارش، حساب کاربری و مسئولیت طرفین به‌صورت شفاف در این صفحه آمده است.',
            'eyebrow' => 'شرایط استفاده',
            'lead' => 'استفاده از وب‌سایت و ثبت سفارش در LUMÉRA به معنای آگاهی از مفاد این صفحه است. متن زیر چارچوب حقوقی فروشگاه را توضیح می‌دهد؛ جزئیات عملیاتی مثل هزینه ارسال یا مهلت مرجوعی، هر جا که هنوز در پنل نهایی نشده، به‌صورت قابل ویرایش مشخص شده است.',
            'sections' => [
                [
                    'heading' => '۱. ماهیت فروشگاه',
                    'paragraphs' => [
                        'LUMÉRA فروشگاه اینترنتی عرضه محصولات آرایشی و مراقبت پوست است. نمایش کالا در سایت به‌معنای تعهد قطعی به موجودی لحظه‌ای نیست؛ موجودی و قیمت در زمان ثبت نهایی سفارش ملاک است.',
                        'مالکیت محتوا، نام تجاری و طراحی رابط کاربری متعلق به فروشگاه است. بازنشر گسترده تصاویر و متون اختصاصی بدون هماهنگی مجاز نیست.',
                    ],
                ],
                [
                    'heading' => '۲. حساب کاربری',
                    'paragraphs' => [
                        'برای ثبت نظر، پیگیری سفارش و تسویه، ساخت حساب با اطلاعات درست توصیه می‌شود. حفظ محرمانگی رمز عبور بر عهده کاربر است. فروشگاه می‌تواند در صورت سوءاستفاده، حساب را محدود کند.',
                        'اطلاعات واردشده در پروفایل باید قابل استناد باشد تا در صورت نیاز به هماهنگی ارسال یا صدور مدارک، ارتباط ممکن باشد.',
                    ],
                ],
                [
                    'heading' => '۳. سفارش، قیمت و پرداخت',
                    'paragraphs' => [
                        'سفارش پس از تکمیل مراحل سبد خرید، ثبت اطلاعات گیرنده و پرداخت موفق قطعی می‌شود. تا پیش از پرداخت، فروشگاه حق به‌روزرسانی قیمت یا موجودی را دارد.',
                        'هرگونه تخفیف، کد یا پیشنهاد ویژه تنها در بازه و شرایط اعلام‌شده در صفحه مربوط معتبر است. سوءاستفاده از خطاهای نمایش قیمت، پس از اطلاع، قابل اصلاح یا لغو است.',
                    ],
                ],
                [
                    'heading' => '۴. محتوا و مسئولیت محصول',
                    'paragraphs' => [
                        'توضیحات محصول برای کمک به انتخاب نوشته شده‌اند و جایگزین مشاوره پزشکی یا پوست نیستند. پیش از استفاده، به‌ویژه در صورت سابقه حساسیت، برچسب کالا و توصیه متخصص را ملاک قرار دهید.',
                        'کاربر مسئول انتخاب آگاهانه کالا است. فروشگاه در حد اطلاعات تأمین‌کننده و مندرجات صفحه محصول پاسخ‌گو است.',
                    ],
                ],
                [
                    'heading' => '۵. مرجوعی و لغو',
                    'paragraphs' => [
                        'سیاست دقیق مرجوعی (مهلت، هزینه ارسال بازگشتی، کالاهای غیرقابل بازگشت مانند محصولات بهداشتی بازشده) باید مطابق رویه نهایی فروشگاه در همین بخش تکمیل شود. تا آن زمان، درخواست بررسی مغایرت، آسیب در حمل یا اشتباه ارسال را از صفحه تماس ثبت کنید تا وضعیت سفارش بررسی شود.',
                        'لغو سفارش پیش از آماده‌سازی ارسال، در صورت امکان فنی، از طریق تماس با فروشگاه پیگیری می‌شود. پس از تحویل به پست یا پیک، شرایط بازگردانی تابع سیاست مرجوعی خواهد بود.',
                    ],
                ],
                [
                    'heading' => '۶. تغییرات',
                    'paragraphs' => [
                        'این متن ممکن است با توسعه فروشگاه به‌روز شود. نسخه جاری همان است که در این صفحه نمایش داده می‌شود. ادامه استفاده از سایت پس از به‌روزرسانی، به‌معنای پذیرش نسخه جدید است.',
                    ],
                ],
            ],
            'related' => [
                ['label' => 'حریم خصوصی', 'url' => $base . '/privacy.php'],
                ['label' => 'راهنمای خرید', 'url' => $base . '/guide.php'],
                ['label' => 'ارسال و تحویل', 'url' => $base . '/shipping.php'],
            ],
        ],
        'guide' => [
            'slug' => 'guide',
            'crumb' => 'راهنمای خرید',
            'title' => 'راهنمای خرید از LUMÉRA',
            'seo_title' => 'راهنمای خرید | LUMÉRA',
            'description' => 'مراحل انتخاب محصول، افزودن به سبد، ثبت سفارش و پیگیری خرید در فروشگاه LUMÉRA را در این راهنما بخوانید.',
            'eyebrow' => 'خرید آگاهانه',
            'lead' => 'خرید آنلاین مراقبت پوست وقتی ساده است که مسیر مشخص باشد. این راهنما از پیدا کردن کالا تا ثبت سفارش را قدم‌به‌قدم توضیح می‌دهد.',
            'sections' => [
                [
                    'heading' => 'پیدا کردن محصول مناسب',
                    'paragraphs' => [
                        'از منوی «دسته‌بندی‌ها» وارد گروه موردنظر شوید یا نام محصول را در جستجوی بالای صفحه بنویسید. در صفحه هر کالا، عنوان فارسی، نام انگلیسی در صورت وجود، ویژگی‌ها و توضیحات را بخوانید تا بافت، کاربرد و حجم کالا روشن شود.',
                        'اگر بین چند گزینه مردد هستید، نظرات خریداران (پس از تأیید فروشگاه) و بخش پیشنهادهای مشابه کمک می‌کنند. موجودی و قیمت همان لحظه را ملاک قرار دهید.',
                    ],
                ],
                [
                    'heading' => 'سبد خرید و حساب کاربری',
                    'paragraphs' => [
                        'با دکمه افزودن به سبد، کالا به سبد منتقل می‌شود. پیش از تسویه، تعداد را بررسی کنید و اگر کد تخفیف دارید، در مرحله مربوط وارد کنید. اعتبار کد و سقف استفاده در همان مرحله مشخص می‌شود.',
                        'ورود به حساب، سابقه سفارش و ثبت نظر را ممکن می‌کند. اگر هنوز حساب ندارید، از لینک ثبت‌نام کنار ورود استفاده کنید. اطلاعات گیرنده باید با آدرس تحویل یکسان باشد.',
                    ],
                ],
                [
                    'heading' => 'تسویه و بعد از خرید',
                    'paragraphs' => [
                        'در صفحه تسویه، روش ارسال و پرداخت را انتخاب می‌کنید. مبلغ نهایی، از جمله هزینه ارسال در صورت محاسبه، پیش از پرداخت نمایش داده می‌شود. تا وقتی دکمه پرداخت را تأیید نکرده‌اید، سفارش قطعی نیست.',
                        'پس از ثبت موفق، وضعیت را از حساب کاربری پیگیری کنید. اگر پرداخت انجام شد اما شماره سفارش مشاهده نشد، از صفحه تماس با ذکر زمان تقریبی پرداخت پیام بگذارید.',
                    ],
                ],
                [
                    'heading' => 'نکته‌های انتخاب مراقبت پوست',
                    'paragraphs' => [
                        'روتین را از پاکسازی و رطوبت‌رسان شروع کنید و محصول جدید را به‌تدریج وارد کنید. تداخل اسیدها، رتینوئید و لایه‌بردارها را در توضیحات کالا ببینید. فروشگاه توصیه عمومی می‌دهد؛ تشخیص پوست با شما و در صورت نیاز با متخصص است.',
                    ],
                ],
            ],
            'related' => [
                ['label' => 'ارسال و تحویل', 'url' => $base . '/shipping.php'],
                ['label' => 'قوانین و مقررات', 'url' => $base . '/terms.php'],
                ['label' => 'تماس با ما', 'url' => $base . '/contact.php'],
            ],
        ],
        'shipping' => [
            'slug' => 'shipping',
            'crumb' => 'ارسال و تحویل',
            'title' => 'روش‌های ارسال و تحویل سفارش',
            'seo_title' => 'ارسال و تحویل سفارش | LUMÉRA',
            'description' => 'نحوه آماده‌سازی، ارسال و تحویل سفارش‌های LUMÉRA؛ هزینه و بازه زمانی بر اساس مقصد در مرحله تسویه اعلام می‌شود.',
            'eyebrow' => 'تحویل سفارش',
            'lead' => 'محصولات آرایشی و مراقبت پوست به بسته‌بندی محافظ و ارسال منظم نیاز دارند. در LUMÉRA سفارش پس از تأیید پرداخت وارد مرحله آماده‌سازی می‌شود و جزئیات حمل در تسویه پیش روی شما قرار می‌گیرد.',
            'sections' => [
                [
                    'heading' => 'آماده‌سازی مرسوله',
                    'paragraphs' => [
                        'پس از پرداخت موفق، سفارش برای کنترل موجودی و بسته‌بندی جدا می‌شود. کالاهای شکننده یا دارای پمپ و شیشه، با محافظ مناسب در جعبه قرار می‌گیرند تا در مسیر آسیب نبینند.',
                        'اگر بخشی از سفارش ناموجود باشد، پیش از ارسال با شما هماهنگ می‌شود؛ ارسال ناقص بدون اطلاع انجام نمی‌شود.',
                    ],
                ],
                [
                    'heading' => 'روش و هزینه ارسال',
                    'paragraphs' => [
                        'روش‌های فعال ارسال (پست، پیک شهری یا باربری) در مرحله تسویه، مطابق تنظیمات فروشگاه، قابل انتخاب است. هزینه بر اساس مقصد، وزن و روش انتخابی محاسبه می‌شود و رقم نهایی را پیش از پرداخت می‌بینید.',
                        'اعداد ثابت هزینه یا روزهای دقیق تحویل را در این متن وارد نکرده‌ایم تا با واقعیت عملیاتی فروشگاه در تضاد نباشد. به‌محض نهایی شدن جدول ارسال، همین بخش از پنل یا این صفحه به‌روز می‌شود.',
                    ],
                ],
                [
                    'heading' => 'تحویل و تأخیر',
                    'paragraphs' => [
                        'تحویل به آدرس ثبت‌شده در سفارش انجام می‌شود. در دسترس بودن گیرنده و صحت کدپستی، تأخیر را کم می‌کند. اگر مرسوله به انبار پست یا پیک برگشت، موضوع را از صفحه تماس پیگیری کنید.',
                        'تأخیر ناشی از تعطیلات، شرایط جوی یا اختلال سرویس حمل خارج از کنترل فروشگاه است؛ در این موارد وضعیت سفارش پس از استعلام از شرکت حمل اطلاع داده می‌شود.',
                    ],
                ],
                [
                    'heading' => 'آسیب در حمل',
                    'paragraphs' => [
                        'هنگام دریافت، ظاهر بسته را بررسی کنید. اگر جعبه مخدوش است یا نشتی دیده می‌شود، موضوع را همان روز از طریق تماس با فروشگاه، همراه با عکس بسته‌بندی، اعلام کنید تا بررسی خسارت آغاز شود.',
                    ],
                ],
            ],
            'related' => [
                ['label' => 'راهنمای خرید', 'url' => $base . '/guide.php'],
                ['label' => 'قوانین و مقررات', 'url' => $base . '/terms.php'],
                ['label' => 'تماس با ما', 'url' => $base . '/contact.php'],
            ],
        ],
        'privacy' => [
            'slug' => 'privacy',
            'crumb' => 'حریم خصوصی',
            'title' => 'حریم خصوصی',
            'seo_title' => 'حریم خصوصی | LUMÉRA',
            'description' => 'نحوه گردآوری، نگهداری و استفاده از اطلاعات کاربران فروشگاه LUMÉRA در این صفحه توضیح داده شده است.',
            'eyebrow' => 'اطلاعات شما',
            'lead' => 'اعتماد به فروشگاه مراقبت پوست، بدون رفتار محترمانه با داده ممکن نیست. این صفحه مشخص می‌کند LUMÉRA چه اطلاعاتی را برای چه منظوری پردازش می‌کند و شما چه اختیاری دارید.',
            'sections' => [
                [
                    'heading' => 'چه داده‌هایی جمع می‌شود',
                    'paragraphs' => [
                        'هنگام ساخت حساب، ثبت سفارش یا ارسال فرم تماس، اطلاعاتی مثل نام، ایمیل، شماره تماس، نشانی تحویل و متن پیام ذخیره می‌شود. داده پرداخت، مطابق درگاه بانکی، در سمت ارائه‌دهنده پرداخت پردازش می‌شود و فروشگاه شماره کامل کارت را ذخیره نمی‌کند.',
                        'مرور سایت ممکن است شناسه نشست و ترجیحات سبد را برای کارکرد فروشگاه نگه دارد. اگر ابزار تحلیل یا تبلیغات ثالث بعداً فعال شود، نوع آن در همین صفحه اعلام خواهد شد.',
                    ],
                ],
                [
                    'heading' => 'هدف استفاده',
                    'paragraphs' => [
                        'از اطلاعات برای انجام سفارش، پشتیبانی، اطلاع وضعیت ارسال، جلوگیری از سوءاستفاده و بهبود تجربه خرید استفاده می‌شود. پیام‌های بازاریابی تنها در صورتی ارسال می‌شود که کانال مربوط در فروشگاه فعال و رضایت لازم اخذ شده باشد.',
                        'فروشگاه داده را به اشخاص ثالث نمی‌فروشد. انتقال به شرکت حمل، درگاه پرداخت یا میزبان فنی، صرفاً برای اجرای سفارش و نگهداری سایت است.',
                    ],
                ],
                [
                    'heading' => 'نگهداری و امنیت',
                    'paragraphs' => [
                        'دسترسی به پنل مدیریت محدود به نقش‌های مجاز است. با این حال هیچ انتقال اینترنتی کاملاً بدون ریسک نیست؛ رمز عبور قوی و خروج از حساب در دستگاه‌های مشترک توصیه می‌شود.',
                        'مدت نگهداری اطلاعات سفارش تابع الزامات حسابداری و پیگیری گارانتی/مرجوعی است. درخواست حذف حساب، در حدی که قانون و سوابق مالی اجازه دهد، از صفحه تماس قابل پیگیری است.',
                    ],
                ],
                [
                    'heading' => 'حقوق شما',
                    'paragraphs' => [
                        'می‌توانید اطلاعات پروفایل را در حساب کاربری به‌روز کنید. برای دسترسی به رونوشت داده‌ها یا اصلاح موردی که در پنل نیست، از فرم تماس استفاده کنید. استفاده از سایت به‌معنای آگاهی از این سیاست است.',
                    ],
                ],
            ],
            'related' => [
                ['label' => 'قوانین و مقررات', 'url' => $base . '/terms.php'],
                ['label' => 'تماس با ما', 'url' => $base . '/contact.php'],
            ],
        ],
    ];
}

function storePageDocument(string $slug): array
{
    global $pdo;

    $documents = storePageDocuments();
    $fallback = $documents[$slug] ?? $documents['about'];

    if (isset($pdo) && $pdo instanceof PDO && function_exists('cmsContentPageGet')) {
        $fromCms = cmsContentPageGet($pdo, $slug);

        if (is_array($fromCms) && ($fromCms['title'] !== '' || $fromCms['lead'] !== '' || $fromCms['sections'] !== [])) {
            return $fromCms;
        }
    }

    return $fallback;
}

function storeAboutPlaceholderValues(): array
{
    return [
        '',
        'درباره ما',
        'توضیحات و متن درباره ما',
        'متن درباره ما',
    ];
}

function storeTextIsPlaceholder(string $text, array $placeholders): bool
{
    $normalized = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);

    return in_array($normalized, $placeholders, true);
}

function storeAboutFallbackBody(): string
{
    $documents = storePageDocuments();
    $doc = $documents['about'];
    $chunks = [$doc['lead']];

    foreach ($doc['sections'] as $section) {
        $chunks[] = $section['heading'];
        foreach ($section['paragraphs'] as $paragraph) {
            $chunks[] = $paragraph;
        }
    }

    return implode("\n\n", $chunks);
}

function storePageRender(array $doc): void
{
    $crumb = (string) ($doc['crumb'] ?? $doc['title'] ?? '');
    $title = (string) ($doc['title'] ?? '');
    $eyebrow = (string) ($doc['eyebrow'] ?? 'LUMÉRA');
    $lead = (string) ($doc['lead'] ?? '');
    $sections = is_array($doc['sections'] ?? null) ? $doc['sections'] : [];
    $related = is_array($doc['related'] ?? null) ? $doc['related'] : [];
    $introHtml = (string) ($doc['intro_html'] ?? '');
    ?>
<main class="content-page">
    <div class="content-page__wrap">
        <nav class="content-page__breadcrumb" aria-label="مسیر صفحه">
            <a href="<?= e(storefrontBasePath() . '/') ?>" class="content-page__breadcrumb-link">خانه</a>
            <span class="content-page__breadcrumb-sep" aria-hidden="true">/</span>
            <span class="content-page__breadcrumb-current"><?= e($crumb) ?></span>
        </nav>

        <header class="content-page__intro">
            <?php if ($eyebrow !== ''): ?>
                <p class="content-page__eyebrow"><?= e($eyebrow) ?></p>
            <?php endif; ?>
            <h1 class="content-page__title"><?= e($title) ?></h1>
            <?php if ($lead !== ''): ?>
                <p class="content-page__lead"><?= e($lead) ?></p>
            <?php endif; ?>
        </header>

        <article class="content-page__card">
            <?php if ($introHtml !== ''): ?>
                <div class="content-page__prose"><?= $introHtml ?></div>
            <?php endif; ?>

            <?php foreach ($sections as $section): ?>
                <?php
                $heading = trim((string) ($section['heading'] ?? ''));
                $paragraphs = is_array($section['paragraphs'] ?? null) ? $section['paragraphs'] : [];
                ?>
                <section class="content-page__section">
                    <?php if ($heading !== ''): ?>
                        <h2 class="content-page__heading"><?= e($heading) ?></h2>
                    <?php endif; ?>
                    <?php foreach ($paragraphs as $paragraph): ?>
                        <p><?= e((string) $paragraph) ?></p>
                    <?php endforeach; ?>
                </section>
            <?php endforeach; ?>
        </article>

        <?php if ($related !== []): ?>
            <nav class="content-page__related" aria-label="صفحه‌های مرتبط">
                <?php foreach ($related as $item): ?>
                    <a class="content-page__related-link" href="<?= e((string) ($item['url'] ?? '')) ?>"><?= e((string) ($item['label'] ?? '')) ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </div>
</main>
    <?php
}

function storefrontUpsertContent(PDO $pdo, array $pairs): void
{
    global $siteContent;

    if ($pairs === []) {
        return;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO site_homepage_content (content_key, content_value)
         VALUES (:content_key, :content_value)
         ON DUPLICATE KEY UPDATE content_value = VALUES(content_value)'
    );

    foreach ($pairs as $key => $value) {
        $stmt->execute([
            'content_key' => (string) $key,
            'content_value' => is_string($value) ? $value : (string) $value,
        ]);
        $siteContent[(string) $key] = is_string($value) ? $value : (string) $value;
    }
}

function ensureStorefrontInformationArchitecture(PDO $pdo): void
{
    static $ran = false;

    if ($ran) {
        return;
    }

    $ran = true;

    global $siteContent;

    if (!is_array($siteContent)) {
        $siteContent = [];
    }

    if (($siteContent['storefront_ia_v1'] ?? '') === '1') {
        return;
    }

    $base = storefrontBasePath();
    $pairs = [];

    $aboutTitle = trim((string) ($siteContent['about_title'] ?? ''));
    $aboutText = trim((string) ($siteContent['about_text'] ?? ''));

    if (storeTextIsPlaceholder($aboutTitle, storeAboutPlaceholderValues()) || $aboutTitle === '') {
        $pairs['about_title'] = 'درباره LUMÉRA';
    }

    if (storeTextIsPlaceholder($aboutText, storeAboutPlaceholderValues())) {
        $pairs['about_text'] = storeAboutFallbackBody();
    }

    $footerDescription = trim((string) ($siteContent['footer_description'] ?? ''));
    $weakFooter = [
        '',
        'توضیحات فوتر',
        'متن فوتر',
        'فروشگاه اینترنتی',
    ];
    $footerLength = function_exists('mb_strlen') ? mb_strlen($footerDescription) : strlen($footerDescription);
    if (storeTextIsPlaceholder($footerDescription, $weakFooter) || $footerLength < 40) {
        $pairs['footer_description'] = 'LUMÉRA فروشگاه گزیده محصولات آرایشی و مراقبت پوست است. از کاتالوگ و راهنمای خرید شروع کنید؛ برای پرسش‌ها، صفحه تماس در دسترس است.';
    }

    $pairs['footer_links_title'] = 'راهنمای فروشگاه';
    $pairs['footer_contact_title'] = 'ارتباط با ما';

    $pairs['footer_link_items'] = json_encode([
        ['text' => 'درباره ما', 'url' => $base . '/about.php'],
        ['text' => 'تماس با ما', 'url' => $base . '/contact.php'],
        ['text' => 'راهنمای خرید', 'url' => $base . '/guide.php'],
        ['text' => 'ارسال و تحویل', 'url' => $base . '/shipping.php'],
        ['text' => 'قوانین و مقررات', 'url' => $base . '/terms.php'],
        ['text' => 'حریم خصوصی', 'url' => $base . '/privacy.php'],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $socialRaw = (string) ($siteContent['footer_social_items'] ?? '');
    $socialItems = json_decode($socialRaw, true);
    if (is_array($socialItems)) {
        $cleaned = [];
        foreach ($socialItems as $row) {
            if (!is_array($row)) {
                continue;
            }
            $label = trim((string) ($row['label'] ?? ''));
            $url = trim((string) ($row['url'] ?? ''));
            if ($label === '' || $url === '' || storefrontUrlLooksUnusable($url)) {
                continue;
            }
            $cleaned[] = ['label' => $label, 'url' => $url];
        }
        $pairs['footer_social_items'] = json_encode($cleaned, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    storefrontUpsertContent($pdo, $pairs);

    if (function_exists('headerMenuEnsureTable')) {
        headerMenuEnsureTable($pdo);
    }

    try {
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        $pdo->exec('DELETE FROM header_menu_items');
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');

        $insert = $pdo->prepare(
            'INSERT INTO header_menu_items (parent_id, title, link_type, link_value, is_active, sort_order)
             VALUES (NULL, :title, :link_type, :link_value, 1, :sort_order)'
        );

        $menu = [
            ['خانه', 'page', 'home'],
            ['محصولات', 'page', 'products'],
            ['دسته‌بندی‌ها', 'page', 'categories'],
            ['پیشنهادها', 'page', 'offers'],
            ['درباره ما', 'page', 'about'],
            ['تماس با ما', 'page', 'contact'],
        ];

        foreach ($menu as $order => $item) {
            $insert->execute([
                'title' => $item[0],
                'link_type' => $item[1],
                'link_value' => $item[2],
                'sort_order' => $order,
            ]);
        }
    } catch (PDOException $exception) {
        // Menu repair should not block storefront rendering.
    }

    storefrontUpsertContent($pdo, ['storefront_ia_v1' => '1']);
}
