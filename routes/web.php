<?php

use App\Models\News;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\NationalController;
use App\Http\Controllers\Frontend\WorldController;
use App\Http\Controllers\Frontend\TechnologyController;
use App\Http\Controllers\Frontend\PoliticsController;
use App\Http\Controllers\Frontend\LifestyleController;
use App\Http\Controllers\Frontend\BusinessController;
use App\Http\Controllers\Frontend\EntertainmentController;
use App\Http\Controllers\Frontend\SportController;
use App\Http\Controllers\Frontend\SignupController;
use App\Http\Controllers\Frontend\SigninController;
use App\Http\Controllers\Maan\MaanuserController;
use App\Http\Controllers\Frontend\SearchController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\NewsController;
use App\Http\Controllers\Admin\NewscategoryController;
use App\Http\Controllers\Admin\NewssubcategoryController;
use App\Http\Controllers\Admin\NewsspecialityController;
use App\Http\Controllers\Admin\BlogController;
use App\Http\Controllers\Admin\BlogcategoryController;
use App\Http\Controllers\Admin\BlogsubcategoryController;
use App\Http\Controllers\Admin\NewsreporterController;
use App\Http\Controllers\Admin\PhotogalleryController;
use App\Http\Controllers\Admin\VideogalleryController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\AjaxController;
use App\Http\Controllers\Admin\CompanyController;
use App\Http\Controllers\Admin\ThemeController;
use App\Http\Controllers\Admin\HeaderController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\FooterController;
use Illuminate\Support\Facades\Artisan;



/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/


// NahauAfrica public site (registered first so it wins for / , /search and the four sections)
require __DIR__.'/nahau.php';

Route::get('/home-one',fn()=>redirect('/',301))->name('home-one');
Route::get('/home-two',fn()=>redirect('/',301))->name('home-two');
Route::get('/author/{slug}', fn($slug) => redirect(nroute('author', ['slug' => $slug])));
Route::get('/subscribe/ajax',[HomeController::class,'subscribeAjax'])->name('subscribe');
//route search

// News category routes ("business", "business.details" ...) are registered at runtime by
// App\Providers\CategoryRouteServiceProvider so that routes can be cached.

Route::get('/photogallery',fn()=>redirect('/',301))->name('photogallery');
Route::get('/photogallery/details/{id}/{slug?}',fn()=>redirect('/',301))->name('photogallery.details');

// route news comments (per-chapter threaded comments, replies, likes/dislikes, +6 pagination)
Route::post('news/comment/{id?}',[\App\Http\Controllers\Frontend\NewsController::class,'maanNewsComment'])->name('news.comment');
Route::get('/api/chapters/{news}/comments', [\App\Http\Controllers\Nahau\CommentController::class, 'index'])->whereNumber('news')->name('nahau.comments.index');
Route::post('/api/chapters/{news}/comments', [\App\Http\Controllers\Nahau\CommentController::class, 'store'])->whereNumber('news')->middleware('throttle:30,1')->name('nahau.comments.store');
Route::post('/api/comments/{comment}/react', [\App\Http\Controllers\Nahau\CommentController::class, 'react'])->whereNumber('comment')->middleware('throttle:60,1')->name('nahau.comments.react');
// route contact us
Route::get('/about-us',fn()=>redirect(nroute('about'),301))->name('aboutus');
Route::get('/contactus',fn()=>redirect(nroute('contact'),301))->name('contactus');
Route::post('/contactus',[\App\Http\Controllers\Frontend\ContactusController::class,'maanNewsContactusStore'])->name('contactus.store');

//route signup
Route::get('/auth/google',[\App\Http\Controllers\Frontend\GoogleLoginController::class,'redirect'])->name('auth.google');
Route::get('/auth/google/callback',[\App\Http\Controllers\Frontend\GoogleLoginController::class,'callback'])->name('auth.google.callback');
Route::get('/signup',fn()=>redirect('/')->with('nahau_panel','register'))->name('signup.page');
Route::post('/signup',[SignupController::class,'maanSignupStore'])->middleware('throttle:8,1,signup_store')->name('signup');
Route::post('/signup/verify',[SignupController::class,'verifyCode'])->middleware('throttle:15,1,signup_verify')->name('signup.verify');
Route::post('/signup/resend',[SignupController::class,'resendCode'])->middleware('throttle:4,1,signup_resend')->name('signup.resend');

//route forgot / reset password (frontend users)
Route::post('/forgot-password',[\App\Http\Controllers\Frontend\PasswordResetController::class,'sendLink'])->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-password/{token}',[\App\Http\Controllers\Frontend\PasswordResetController::class,'form'])->name('password.reset');
Route::post('/reset-password',[\App\Http\Controllers\Frontend\PasswordResetController::class,'reset'])->middleware('throttle:10,1')->name('password.update');

//route signin
Route::get('/signin', function (\Illuminate\Http\Request $request) {
    if ($request->filled('return_to')) {
        session(['url.intended' => $request->query('return_to')]);
    }
    return redirect('/' . ($request->filled('return_to') ? '?return_to=' . urlencode($request->query('return_to')) : ''))
        ->with('nahau_panel', 'login');
})->name('signin.page');

Route::post('/api/set-intended-read', function (\Illuminate\Http\Request $request) {
    if ($request->filled('return_to')) {
        session(['url.intended' => $request->input('return_to')]);
    }
    return response()->json(['ok' => true]);
});
Route::get('/api/latest-stories', [\App\Http\Controllers\Nahau\PageController::class, 'latestStories'])->name('api.latest.stories');
Route::get('/auth/lockout-status',[SigninController::class,'lockoutStatus'])->name('auth.lockout.status');
Route::post('/signin',[SigninController::class,'maanSigninLogin'])->middleware('throttle:60,1')->name('signin');
Route::get('/signout',[SigninController::class, 'maanSignout'])->name('signout');
// Route login
Route::get('/login',[AuthController::class,'maanIndex'])->name('login');
Route::post('/login',[AuthController::class,'maanLogin'])->middleware('throttle:60,1');
Route::get('/logout',[AuthController::class,'maanLogout'])->name('logout');

// User invitation acceptance routes
Route::get('/invitation/accept/{token}', [\App\Http\Controllers\Auth\InvitationController::class, 'acceptForm'])->name('invitation.accept');
Route::post('/invitation/accept/{token}', [\App\Http\Controllers\Auth\InvitationController::class, 'acceptStore'])->middleware('throttle:10,1')->name('invitation.accept.store');

// Section Editor dedicated workspace (/sectioneditor/*) — NO story creation
Route::prefix('sectioneditor')->middleware(['auth', 'adminlang', 'admin.pw_fresh', 'role:section-editor,super-admin,admin'])->name('sectioneditor.')->controller(\App\Http\Controllers\SectionEditor\SectionEditorController::class)->group(function () {
    Route::get('/', 'dashboard')->name('dashboard');
    Route::get('/dashboard', 'dashboard');

    // Homepage "New Story Chapters" spotlights (max 3 slides — list, add, edit, delete, clear)
    Route::get('new-chapters', 'newChaptersEdit')->name('newchapters.edit');
    Route::post('new-chapters', 'newChaptersStore')->name('newchapters.store');
    Route::put('new-chapters', 'newChaptersUpdate')->name('newchapters.update');
    Route::delete('new-chapters/{itemId}', 'newChaptersDestroy')->name('newchapters.destroy');
    Route::delete('new-chapters', 'newChaptersClear')->name('newchapters.clear');

    // Homepage "Explore our sections" cards (Fiction, Relationships, Jobs, African Heroes + show/hide)
    Route::get('explore-sections', 'exploreSectionsEdit')->name('explore.edit');
    Route::put('explore-sections', 'exploreSectionsUpdate')->name('explore.update');

    // Notifications of all newly published chapters grouped by story (collapsible + Publish -> Edit)
    Route::get('notifications', 'notificationsIndex')->name('notifications.index');
    Route::post('notifications/{news}/review', 'notificationMarkReviewed')->whereNumber('news')->name('notifications.review');
    Route::post('notifications/clear-all', 'notificationsClearAll')->name('notifications.clearAll');

    // Policy pages (Privacy notice, Terms of use, Copyright, etc.)
    Route::get('pages', 'pagesIndex')->name('pages.index');
    Route::get('pages/create', 'pagesCreate')->name('pages.create');
    Route::post('pages', 'pagesStore')->name('pages.store');
    Route::get('pages/{id}/edit', 'pagesEdit')->whereNumber('id')->name('pages.edit');
    Route::put('pages/{id}', 'pagesUpdate')->whereNumber('id')->name('pages.update');
    Route::delete('pages/{id}', 'pagesDestroy')->whereNumber('id')->name('pages.destroy');

    // Our Team (add, edit, delete)
    Route::get('team', 'teamIndex')->name('team.index');
    Route::post('team', 'teamStore')->name('team.store');
    Route::put('team/{id}', 'teamUpdate')->whereNumber('id')->name('team.update');
    Route::delete('team/{id}', 'teamDestroy')->whereNumber('id')->name('team.destroy');

    // Contact Us (inside About Us section & /contact)
    Route::get('contact', 'contactEdit')->name('contact.edit');
    Route::put('contact', 'contactUpdate')->name('contact.update');

    // Our Mission & Vision (inside About Us section)
    Route::get('mission-vision', 'missionVisionEdit')->name('mission.edit');
    Route::put('mission-vision', 'missionVisionUpdate')->name('mission.update');

    // What We Stand For cards (inside About Us section)
    Route::get('what-we-stand-for', 'standForIndex')->name('standfor.index');
    Route::post('what-we-stand-for', 'standForStore')->name('standfor.store');
    Route::put('what-we-stand-for/{cardId}', 'standForUpdate')->name('standfor.update');
    Route::delete('what-we-stand-for/{cardId}', 'standForDestroy')->name('standfor.destroy');

    // Editorial Standards (About Us #standards & /editorial-standards)
    Route::get('editorial-standards', 'editorialStandardsEdit')->name('standards.edit');
    Route::put('editorial-standards', 'editorialStandardsUpdate')->name('standards.update');

    // Write for Us (Intro Banner, What We Publish cards, How It Works cards)
    Route::get('write-for-us', 'writeForUsIndex')->name('write.index');
    Route::put('write-for-us/intro', 'writeIntroUpdate')->name('write.intro.update');
    Route::post('write-for-us/publish-cards', 'whatWePublishStore')->name('write.publish.store');
    Route::put('write-for-us/publish-cards/{cardId}', 'whatWePublishUpdate')->name('write.publish.update');
    Route::delete('write-for-us/publish-cards/{cardId}', 'whatWePublishDestroy')->name('write.publish.destroy');
    Route::post('write-for-us/steps', 'howItWorksStore')->name('write.steps.store');
    Route::put('write-for-us/steps/{cardId}', 'howItWorksUpdate')->name('write.steps.update');
    Route::delete('write-for-us/steps/{cardId}', 'howItWorksDestroy')->name('write.steps.destroy');

    // Opportunities (overview ready for next job-creation phase)
    Route::get('opportunities', 'opportunitiesIndex')->name('opportunities.index');

    // Subscribers & New Story Alerts (moved from Admin to Section Editor)
    Route::get('subscribers', [\App\Http\Controllers\Admin\SubscribersAdminController::class, 'sectionEditorIndex'])->name('subscribers.index');
    Route::post('subscribers/send', [\App\Http\Controllers\Admin\SubscribersAdminController::class, 'send'])->name('subscribers.send');
    Route::delete('subscribers/{id}', [\App\Http\Controllers\Admin\SubscribersAdminController::class, 'destroy'])->whereNumber('id')->name('subscribers.destroy');
});

// Editor-in-Chief dedicated workspace (/editor/*)
Route::prefix('editor')->middleware(['auth', 'adminlang', 'admin.pw_fresh', 'role:editor,super-admin,admin'])->name('editor.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\PanelController::class, 'dashboard'])->name('dashboard');
    Route::get('/dashboard', [\App\Http\Controllers\Admin\PanelController::class, 'dashboard']);

    Route::prefix('stories')->name('stories')->controller(\App\Http\Controllers\Admin\StoriesAdminController::class)->group(function () {
        Route::get('/', 'index');
        Route::patch('{id}/visibility', 'toggleVisibility')->whereNumber('id')->name('.visibility');
        Route::post('{id}/approve', 'approve')->whereNumber('id')->name('.approve');
        Route::post('{id}/reject', 'reject')->whereNumber('id')->name('.reject');
        Route::post('alerts/{alert}/notify-author', 'forwardAlertToAuthor')->whereNumber('alert')->name('.alerts.notifyAuthor');
        Route::post('alerts/{alert}/dismiss', 'dismissAlert')->whereNumber('alert')->name('.alerts.dismiss');
        Route::get('{id}/preview', 'preview')->whereNumber('id')->name('.preview');
    });

    Route::prefix('translations')->name('translations.')->controller(\App\Http\Controllers\Admin\TranslationModerationController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('preview/{news}', 'preview')->whereNumber('news')->name('preview');
        Route::patch('{translation}/visibility', 'toggleTranslation')->whereNumber('translation')->name('visibility');
        Route::patch('audios/{audio}/visibility', 'toggleAudio')->whereNumber('audio')->name('audios.visibility');
    });

    Route::prefix('nahau')->name('nahau.')->controller(\App\Http\Controllers\Admin\NahauAdminController::class)->group(function () {
        Route::get('/', fn () => redirect()->route('editor.dashboard'))->name('dashboard');
        Route::get('messages/{id}/view', 'messageView')->whereNumber('id')->name('messages.view');
        Route::post('messages/{id}/reply', 'messageReply')->whereNumber('id')->name('messages.reply');
        Route::get('{res}', 'index')->name('index');
        Route::get('{res}/create', 'create')->name('create');
        Route::post('{res}', 'store')->name('store');
        Route::get('{res}/{id}/edit', 'edit')->whereNumber('id')->name('edit');
        Route::put('{res}/{id}', 'update')->whereNumber('id')->name('update');
        Route::patch('{res}/{id}/toggle/{field}', 'toggle')->whereNumber('id')->name('toggle');
        Route::post('carousel/{id}/extend', 'extendSlide')->whereNumber('id')->name('carousel.extend');
        Route::get('heroes/{id}/preview', 'heroPreview')->whereNumber('id')->name('hero.preview');
        Route::post('heroes/{id}/activate', 'heroActivate')->whereNumber('id')->name('hero.activate');
        Route::get('submissions/{id}/preview', 'submissionPreview')->whereNumber('id')->name('submission.preview');
        Route::get('submissions/{id}/file', 'submissionFile')->whereNumber('id')->name('submission.file');
        Route::post('submissions/{id}/decide', 'submissionDecide')->whereNumber('id')->name('submission.decide');
        Route::delete('{res}/{id}', 'destroy')->whereNumber('id')->name('destroy');
    });
});

// Translator dedicated workspace (/translator/*) — translations & chapter audio studio
Route::prefix('translator')->middleware(['auth', 'adminlang', 'admin.pw_fresh', 'role:translator,super-admin,admin,editor'])->name('translator.')->controller(\App\Http\Controllers\Translator\TranslatorController::class)->group(function () {
    Route::get('/', 'dashboard')->name('dashboard');
    Route::get('/dashboard', 'dashboard');
    Route::get('/stories', 'storiesIndex')->name('stories.index');
    Route::get('/stories/{news}', 'storyShow')->whereNumber('news')->name('stories.show');
    Route::get('/notifications', 'notificationsIndex')->name('notifications.index');
    Route::post('/notifications/{news}/clear', 'notificationClear')->whereNumber('news')->name('notifications.clear');
    Route::post('/notifications/alerts/{alert}/clear', 'alertClear')->whereNumber('alert')->name('notifications.alerts.clear');
    Route::post('/notifications/clear-all', 'notificationsClearAll')->name('notifications.clearAll');
    Route::post('/languages', 'storeLanguage')->name('languages.store');
    Route::delete('/languages/{code}', 'destroyLanguage')->name('languages.destroy');
    Route::post('/chapters/{news}/translation', 'saveTranslation')->whereNumber('news')->name('chapters.translation.save');
    Route::post('/chapters/{news}/audio/generate', 'generateAudio')->whereNumber('news')->name('chapters.audio.generate');
    Route::post('/chapters/{news}/audio/upload', 'uploadAudio')->whereNumber('news')->name('chapters.audio.upload');
    Route::post('/chapters/{news}/audio/sync', 'syncAudio')->whereNumber('news')->name('chapters.audio.sync');
    Route::post('/chapters/{news}/audio/publish', 'publishAudio')->whereNumber('news')->name('chapters.audio.publish');
    Route::delete('/chapters/{news}/audio', 'destroyAudio')->whereNumber('news')->name('chapters.audio.destroy');
});

// Route admin all
Route::prefix('admin')->middleware(['auth', 'adminlang', 'admin.pw_fresh'])->name('admin.')->group(function (){
    Route::get('/password/expired', [\App\Http\Controllers\Admin\PanelController::class, 'passwordExpiredForm'])->name('password.expired');
    Route::post('/password/expired', [\App\Http\Controllers\Admin\PanelController::class, 'passwordExpiredUpdate'])->middleware('throttle:10,1')->name('password.expired.save');
    Route::get('/lang/{lang}', function (\Illuminate\Http\Request $r, string $lang) {
        return redirect()->back(fallback: route('admin.dashboard'))->withCookie(cookie('nh_lang', $lang === 'en' ? 'en' : 'sw', 60 * 24 * 365));
    })->whereIn('lang', ['sw', 'en'])->name('lang');
    Route::get('/',[\App\Http\Controllers\Admin\PanelController::class,'dashboard'])->name('dashboard');
    Route::get('/dashboard',[\App\Http\Controllers\Admin\PanelController::class,'dashboard']);
    Route::get('/analytics/{section}', [\App\Http\Controllers\Admin\PanelController::class, 'analyticsSection'])
        ->middleware('role:super-admin,admin')
        ->whereIn('section', ['content', 'readers', 'authors', 'translation', 'subscribers', 'inquiries', 'technical', 'editorial'])
        ->name('analytics');

    // NahauAfrica panel: my profile and password (everybody), users and roles (Administrator only)
    Route::prefix('panel')->name('panel.')->controller(\App\Http\Controllers\Admin\PanelController::class)->group(function () {
        Route::get('profile', 'profile')->name('profile');
        Route::post('profile', 'profileSave')->name('profile.save');
        Route::get('duties', 'duties')->name('duties');
        Route::get('password', 'password')->name('password');
        Route::post('password', 'passwordSave')->name('password.save')->middleware('throttle:10,1');
        Route::middleware('role:super-admin,admin')->group(function () {
            Route::get('users', 'users')->name('users');
            Route::get('users/create', 'userCreate')->name('users.create');
            Route::post('users', 'userStore')->name('users.store');
            Route::get('users/{user}/edit', 'userEdit')->name('users.edit');
            Route::put('users/{user}', 'userUpdate')->name('users.update');
            Route::post('users/{user}/resend-invite', 'userResendInvite')->name('users.resend');
            Route::delete('users/{user}', 'userDestroy')->name('users.destroy');
        });
    });

    // Audit Activity: read-only trail of who did what (Administrator only)
    Route::middleware('role:super-admin,admin')->prefix('audit')->name('audit')->controller(\App\Http\Controllers\Admin\AuditController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('export', 'export')->name('.export');
        Route::get('{log}', 'show')->whereNumber('log')->name('.show');
    });

    // Translations & Chapter Audios moderation (Administrator & Editor-in-Chief)
    Route::middleware('role:super-admin,admin,editor')->prefix('translations')->name('translations.')->controller(\App\Http\Controllers\Admin\TranslationModerationController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('preview/{news}', 'preview')->whereNumber('news')->name('preview');
        Route::patch('{translation}/visibility', 'toggleTranslation')->whereNumber('translation')->name('visibility');
        Route::patch('audios/{audio}/visibility', 'toggleAudio')->whereNumber('audio')->name('audios.visibility');
    });

    Route::prefix('stories')->name('stories')->middleware('role:super-admin,admin,editor,translator,contributor,reporter')->group(function () {
        Route::controller(\App\Http\Controllers\Admin\StoriesAdminController::class)->group(function () {
            Route::get('/', 'index');
            Route::get('create', 'create')->name('.create');
            Route::post('/', 'store')->name('.store');
            Route::get('{id}/edit', 'edit')->whereNumber('id')->name('.edit');
            Route::put('{id}', 'update')->whereNumber('id')->name('.update');
            Route::patch('{id}/visibility', 'toggleVisibility')->whereNumber('id')->name('.visibility');
            Route::post('{id}/approve', 'approve')->whereNumber('id')->name('.approve');
            Route::post('{id}/reject', 'reject')->whereNumber('id')->name('.reject');
            Route::post('alerts/{alert}/notify-author', 'forwardAlertToAuthor')->whereNumber('alert')->name('.alerts.notifyAuthor');
            Route::post('alerts/{alert}/dismiss', 'dismissAlert')->whereNumber('alert')->name('.alerts.dismiss');
            Route::get('{id}/preview', 'preview')->whereNumber('id')->name('.preview');
            Route::delete('{id}', 'destroy')->whereNumber('id')->name('.destroy');
        });

        Route::prefix('studio')->name('.studio.')->controller(\App\Http\Controllers\Admin\AdminStoryStudioController::class)->group(function () {
            Route::get('/', 'mine')->name('mine');
            Route::get('create', 'storyCreate')->name('create');
            Route::get('{id}/edit', 'storyEdit')->whereNumber('id')->name('edit');
            Route::post('save-details', 'storySaveDetails')->name('saveDetails');
            Route::post('{id}/part/create', 'partCreate')->whereNumber('id')->name('partCreate');
            Route::get('{id}/part/{partId}', 'partWrite')->whereNumber(['id', 'partId'])->name('partWrite');
            Route::post('part/{partId}/save', 'partSave')->whereNumber('partId')->name('partSave');
            Route::post('part/{partId}/upload-image', 'partUploadImage')->whereNumber('partId')->name('partUploadImage');
            Route::post('part/{partId}/publish', 'partPublish')->whereNumber('partId')->name('partPublish');
            Route::delete('part/{partId}', 'partDelete')->whereNumber('partId')->name('partDelete');
            Route::delete('{id}', 'storyDelete')->whereNumber('id')->name('delete');
            Route::get('{id}/preview/{partId?}', 'storyReaderPreview')->whereNumber('id')->name('readerPreview');
        });
    });

    Route::middleware('role:super-admin,admin')->group(function () {
        Route::get('/site-sections', [\App\Http\Controllers\Admin\SiteSectionsAdminController::class, 'index'])->name('site-sections.index');
        Route::patch('/site-sections/{key}/toggle', [\App\Http\Controllers\Admin\SiteSectionsAdminController::class, 'toggle'])->name('site-sections.toggle');

        Route::get('/subscribers', [\App\Http\Controllers\Admin\SubscribersAdminController::class, 'index'])->name('subscribers.index');
        Route::delete('/subscribers/{id}', [\App\Http\Controllers\Admin\SubscribersAdminController::class, 'destroy'])->whereNumber('id')->name('subscribers.destroy');
    });

    Route::prefix('nahau')->name('nahau.')->middleware('role:super-admin,admin,editor,section-editor,translator')->controller(\App\Http\Controllers\Admin\NahauAdminController::class)->group(function () {
        Route::get('/','dashboard')->name('dashboard');
        Route::get('messages/{id}/view','messageView')->whereNumber('id')->name('messages.view');
        Route::post('messages/{id}/reply','messageReply')->whereNumber('id')->name('messages.reply');
        Route::get('authors/invite','authorInviteForm')->name('authors.inviteForm');
        Route::post('authors/invite','authorInviteStore')->name('authors.inviteStore');
        Route::patch('authors/{id}/block','authorToggleBlock')->whereNumber('id')->name('authors.block');
        Route::delete('authors/{id}','authorDestroy')->whereNumber('id')->name('authors.destroy');
        Route::get('{res}','index')->name('index');
        Route::get('{res}/create','create')->name('create');
        Route::post('{res}','store')->name('store');
        Route::get('{res}/{id}/edit','edit')->whereNumber('id')->name('edit');
        Route::put('{res}/{id}','update')->whereNumber('id')->name('update');
        Route::patch('{res}/{id}/toggle/{field}','toggle')->whereNumber('id')->name('toggle');
        Route::post('carousel/{id}/extend','extendSlide')->whereNumber('id')->name('carousel.extend');
        Route::get('heroes/{id}/preview','heroPreview')->whereNumber('id')->name('hero.preview');
        Route::post('heroes/{id}/activate','heroActivate')->whereNumber('id')->name('hero.activate');
        Route::get('submissions/{id}/preview','submissionPreview')->whereNumber('id')->name('submission.preview');
        Route::get('submissions/{id}/file','submissionFile')->whereNumber('id')->name('submission.file');
        Route::post('submissions/{id}/decide','submissionDecide')->whereNumber('id')->name('submission.decide');
        Route::delete('{res}/{id}','destroy')->whereNumber('id')->name('destroy');
    });
    Route::group(['middleware'=>['role:super-admin']],function (){

        //Route role
        Route::get('roles',[RoleController::class, 'maanRoleIndex'])->name('role');
        Route::post('roles',[RoleController::class, 'maanRoleStore']);
        Route::get('roles/edit/{id}',[RoleController::class,'maanRoleEdit'])->name('role.edit');
        Route::match(['put', 'patch'],'role/update/{id}',[RoleController::class,'maanRoleUpdate'])->name('role.update');
        Route::delete('roles/destroy/{id}',[RoleController::class,'maanRoleDestroy'])->name('role.destroy');

    });

    Route::group(['middleware'=>['role:super-admin,admin,editor']],function (){

        //Route user
        Route::get('/user',[UserController::class,'maanUserIndex'])->name('user');
        //Route user create
        Route::get('/user/create',[UserController::class,'maanUserCreate'])->name('user.create');
        //Route user store
        Route::post('/user',[UserController::class,'maanUserStore']);
        //Route user edit
        Route::get('/user/edit/{user}',[UserController::class,'maanUserEdit'])->name('user.edit');
        //Route user update
        Route::match(['put', 'patch'],'/user/update/{user}',[UserController::class,'maanUserUpdate'])->name('user.update');
        //user ajax route
        Route::get('/user/ajax', [UserController::class, 'maanUserAjax'])->name('user.ajax');

        //Route user destroy
        Route::delete('/user/destroy/{user}',[UserController::class,'maanUserDestroy'])->name('user.destroy');

        //Route settings
        Route::get('/settings',[SettingsController::class,'maanSettingsIndex'])->name('settings.index');
        Route::post('/settings',[SettingsController::class,'maanSettingsStore'])->name('settings.store');
        Route::match(['put', 'patch'],'/settings/update/{settings}',[SettingsController::class,'maanSettingsUpdate'])->name('settings.update');
        Route::delete('/settings/destroy/{settings}',[SettingsController::class,'maanSettingsDestroy'])->name('settings.destroy');
        //Route company..
        Route::get('/company',[CompanyController::class,'maanCompanyIndex'])->name('company.index');
        Route::post('/company',[CompanyController::class,'maanCompanyStore'])->name('company.store');
        Route::match(['put', 'patch'],'/company/update/{company}',[CompanyController::class,'maanCompanyUpdate'])->name('company.update');
        Route::delete('/company/destroy/{company}',[CompanyController::class,'maanCompanyDestroy'])->name('company.destroy');
        // Route theme settings
        Route::prefix('theme')->name('theme.')->controller(ThemeController::class)->group(function () {
            Route::get('/','maanThemeIndex')->name('index');
            Route::post('/','maanThemeStore')->name('store');
            Route::put('/update/{theme}','maanThemeUpdate')->name('update');
            Route::delete('destroy/{theme}','maanThemeDestroy')->name('destroy');
            Route::get('/color','maanThemeColor')->name('color');
        });
        // Route seo
        Route::prefix('seo')->name('seo.')->group(function (){
            Route::get('/',[\App\Http\Controllers\Admin\SeooptimizationController::class,'maanSeooptimzationIndex'])->name('index');
            Route::post('/',[\App\Http\Controllers\Admin\SeooptimizationController::class,'maanSeooptimzationStore'])->name('store');
            Route::match(['put', 'patch'],'/update/{seooptimization}',[\App\Http\Controllers\Admin\SeooptimizationController::class,'maanSeooptimzationUpdate'])->name('update');
            Route::get('/sitemap',[\App\Http\Controllers\Admin\SeooptimizationController::class,'maanSeooptimzationSitemape'])->name('sitemap');
        });
        Route::prefix('ads')->name('ads.')->group(function (){
            Route::get('/',[\App\Http\Controllers\Admin\AdvertisementController::class,'maanAdvertisementIndex'])->name('index');
            Route::post('/',[\App\Http\Controllers\Admin\AdvertisementController::class,'maanAdvertisementStore'])->name('store');
            Route::match(['put', 'patch'],'/update/{advertisement}',[\App\Http\Controllers\Admin\AdvertisementController::class,'maanAdvertisementUpdate'])->name('update');
            Route::delete('/destroy/{advertisement}',[\App\Http\Controllers\Admin\AdvertisementController::class,'maanAdvertisementDestroy'])->name('destroy');
            Route::post('/googleanalytics',[\App\Http\Controllers\Admin\AdvertisementController::class,'maanAdvertisementGoogleAnalyticsStore'])->name('googleanalytics.store');
            Route::match(['put', 'patch'],'/googleanalytics/update/{googleanalytic}',[\App\Http\Controllers\Admin\AdvertisementController::class,'maanAdvertisementGoogleAnalyticsUpdate'])->name('googleanalytics.update');
            //Route news category delete
            Route::delete('/googleanalytics/destroy/{googleanalytic}',[\App\Http\Controllers\Admin\AdvertisementController::class,'maanAdvertisementGoogleAnalyticsDestroy'])->name('googleanalytics.destroy');

        });
        Route::prefix('social')->name('social.')->group(function () {
            Route::get('/',[\App\Http\Controllers\Admin\SocialshareController::class,'maanSocialIndex'])->name('index');
            Route::post('/',[\App\Http\Controllers\Admin\SocialshareController::class,'maanSocialStore'])->name('store');
            Route::match(['put', 'patch'],'/update/{socialshare}',[\App\Http\Controllers\Admin\SocialshareController::class,'maanSocialUpdate'])->name('update');
            Route::delete('/destroy/{socialshare}',[\App\Http\Controllers\Admin\SocialshareController::class,'maanSocialDestroy'])->name('destroy');
        });
        // Route Header
        Route::prefix('header')->name('header.')->group(function () {
            Route::get('/',[HeaderController::class,'maanHeaderIndex'])->name('index');
            Route::get('/create',[HeaderController::class,'maanHeaderCreate'])->name('create');
            Route::post('/store',[HeaderController::class,'maanHeaderStore'])->name('store');
            Route::get('/edit/{id}',[HeaderController::class,'maanHeaderEdit'])->name('edit');
            Route::post('/update/{id}',[HeaderController::class,'maanHeaderUpdate'])->name('update');
            Route::delete('/destroy/{id}',[HeaderController::class,'maanHeaderDestroy'])->name('destroy');
        });
        // Route Footer
        Route::prefix('footer')->name('footer.')->group(function () {
            Route::get('/',[FooterController::class,'maanFooterIndex'])->name('index');
            Route::get('/create',[FooterController::class,'maanFooterCreate'])->name('create');
            Route::post('/store',[FooterController::class,'maanFooterStore'])->name('store');
            Route::get('/edit/{id}',[FooterController::class,'maanFooterEdit'])->name('edit');
            Route::post('/update/{id}',[FooterController::class,'maanFooterUpdate'])->name('update');
            Route::delete('/destroy/{id}',[FooterController::class,'maanFooterDestroy'])->name('destroy');
        });
        Route::get('/subscriber',[\App\Http\Controllers\Admin\SubscriberController::class,'index'])->name('subscriber');
        Route::delete('/subscriber/destroy/{id}',[\App\Http\Controllers\Admin\SubscriberController::class,'destroy'])->name('subscriber.destroy');

    });
    Route::group(['middleware'=>['role:super-admin,admin,editor,reporter,section-editor,translator,contributor']],function(){

        //Route news category
        Route::get('/news/category',[NewscategoryController::class,'maanNewsCategoryIndex'])->name('news.category');
        //Route news category store
        Route::post('/news/category',[NewscategoryController::class,'maanNewsCategoryStore']);
        //Route news category update
        Route::match(['put', 'patch'],'/news/category/update/{newscategory}',[NewscategoryController::class,'maanNewsCategoryUpdate'])->name('news.category.update');
        //Route news category delete
        Route::delete('/news/category/destroy/{newscategory}',[NewscategoryController::class,'maanNewsCategoryDestroy'])->name('news.category.destroy');
        //Route news sub-category
        Route::get('/news/subcategory',[NewssubcategoryController::class,'maanNewsSubcategoryIndex'])->name('news.subcategory');
        //Route news sub-category store
        Route::post('/news/subcategory',[NewssubcategoryController::class,'maanNewsSubcategoryStore']);
        //Route news sub-category update
        Route::match(['put', 'patch'],'/news/subcategory/update/{newssubcategory}',[NewssubcategoryController::class,'maanNewsSubcategoryUpdate'])->name('news.subcategory.update');
        //Route news sub-category delete
        Route::delete('/news/subcategory/destroy/{newssubcategory}',[NewssubcategoryController::class,'maanNewsSubcategoryDestroy'])->name('news.subcategory.destroy');
        //Route news speciality
        Route::get('/news/speciality',[NewsspecialityController::class,'maanNewsSpecialityIndex'])->name('news.speciality');
        //Route news speciality update
        Route::match(['put', 'patch'],'/news/speciality/update/{newsspeciality}',[NewsspecialityController::class,'maanNewsSpecialityUpdate'])->name('news.speciality.update');

        //Route news
        Route::get('/news', fn () => redirect()->route('admin.stories'))->name('news');
        //Route news create
        Route::get('/news/create', fn () => redirect()->route('admin.stories'))->name('news.create');
        //Route news store
        Route::post('/news',[NewsController::class,'maanNewsStore']);
        //Route news edit
        Route::get('/news/edit/{news?}', fn ($news = null) => redirect()->route('admin.stories'))->name('news.edit');
        //Route news update
        Route::match(['put','patch'],'/news/update/{news}',[NewsController::class,'maanNewsUpdate'])->name('news.update');
        //Route news delete
        Route::delete('/news/destroy/{news}',[NewsController::class,'maanNewsDestroy'])->name('news.destroy');
        //Route photogallery
        Route::get('/photogallery',[PhotogalleryController::class,'maanPhotogalleryIndex'])->name('photogallery');
        //Route photogallery store
        Route::post('/photogallery',[PhotogalleryController::class,'maanPhotogalleryStore']);
        //Route photogallery edit
        Route::get('/photogallery/edit/{photogallery}',[PhotogalleryController::class,'maanPhotogalleryEdit'])->name('photogallery.edit');
        //Route photogallery update
        Route::match(['put', 'patch'],'/photogallery/update/{photogallery}',[PhotogalleryController::class,'maanPhotogalleryUpdate'])->name('photogallery.update');
        //Route photogallery delete
        Route::delete('/photogallery/destroy/{photogallery}',[PhotogalleryController::class,'maanPhotogalleryDestroy'])->name('photogallery.destroy');
        //Route videogallery
        Route::get('/videogallery',[VideogalleryController::class,'maanVideogalleryIndex'])->name('videogallery');
        //Route videogallery create
        Route::get('/videogallery/create',[VideogalleryController::class,'maanVideogalleryCreate'])->name('videogallery.create');
        //Route videogallery store
        Route::post('/videogallery',[VideogalleryController::class,'maanVideogalleryStore']);
        //Route videogallery edit
        Route::get('/videogallery/edit/{videogallery}',[VideogalleryController::class,'maanVideogalleryEdit'])->name('videogallery.edit');
        //Route videogallery update
        Route::match(['put', 'patch'],'/videogallery/update/{videogallery}',[VideogalleryController::class,'maanVideogalleryUpdate'])->name('videogallery.update');
        //Route videogallery delete
        Route::delete('/videogallery/destroy/{videogallery}',[VideogalleryController::class,'maanVideogalleryDestroy'])->name('videogallery.destroy');

    });

    Route::group(['middleware'=>['role:super-admin,admin,editor,reporter,accountent']],function (){

//Route blog category
        Route::get('/blog/category',[BlogcategoryController::class,'maanBlogCategoryIndex'])->name('blog.category');
        //Route blog category store
        Route::post('/blog/category',[BlogcategoryController::class,'maanBlogCategoryStore']);
        //Route blog category update
        Route::match(['put', 'patch'],'/blog/category/update/{blogcategory}',[BlogcategoryController::class,'maanBlogCategoryUpdate'])->name('blog.category.update');
        //Route blog category delete
        Route::delete('/blog/category/destroy/{blogcategory}',[BlogcategoryController::class,'maanBlogCategoryDestroy'])->name('blog.category.destroy');
        //Route blog sub-category
        Route::get('/blog/subcategory',[BlogsubcategoryController::class,'maanBlogSubcategoryIndex'])->name('blog.subcategory');
        //Route blog sub-category store
        Route::post('/blog/subcategory',[BlogsubcategoryController::class,'maanBlogSubcategoryStore']);
        //Route blog sub-category update
        Route::match(['put', 'patch'],'/blog/subcategory/update/{blogsubcategory}',[BlogsubcategoryController::class,'maanBlogSubcategoryUpdate'])->name('blog.subcategory.update');
        Route::delete('/blog/subcategory/destroy/{blogsubcategory}',[BlogsubcategoryController::class,'maanBlogSubcategoryDestroy'])->name('blog.subcategory.destroy');
        //Route blog
        Route::get('/blog',[BlogController::class,'maanBlogIndex'])->name('blog');
        //Route blog create
        Route::get('/blog/create',[BlogController::class,'maanBlogCreate'])->name('blog.create');
        //Route blog store
        Route::post('/blog',[BlogController::class,'maanBlogStore']);
        //Route blog edit
        Route::get('/blog/edit/{blog?}',[BlogController::class,'maanBlogEdit'])->name('blog.edit');
        //Route blog update
        Route::match(['put','patch'],'/blog/update/{blog}',[BlogController::class,'maanBlogUpdate'])->name('blog.update');
        //Route blog delete
        Route::delete('/blog/destroy/{blog}',[BlogController::class,'maanBlogDestroy'])->name('blog.destroy');

        //Route reporter
        Route::get('/reporter',[NewsreporterController::class,'maanReporterIndex'])->name('reporter');
        //Route reporter create
        Route::get('/reporter/create',[NewsreporterController::class,'maanReporterCreate'])->name('reporter.create');
        //Route reporter store
        Route::post('/reporter',[NewsreporterController::class,'maanReporterStore']);
        //Route reporter edit
        Route::get('/reporter/edit/{reporter}',[NewsreporterController::class,'maanReporterEdit'])->name('reporter.edit');
        //Route reporter update
        Route::match(['put', 'patch'],'/reporter/update/{reporter}',[NewsreporterController::class,'maanReporterUpdate'])->name('reporter.update');
        //Route reporter delete
        Route::delete('/reporter/destroy/{reporter}',[NewsreporterController::class,'maanReporterDestroy'])->name('reporter.destroy');
        //Route contact
        Route::get('contact',[\App\Http\Controllers\Admin\ContactController::class,'maancontact'])->name('contact');
        //Route contact delete
        Route::delete('contact/destroy/{id}',[\App\Http\Controllers\Admin\ContactController::class,'maancontactdestroy'])->name('contact.destroy');
    });

    //Route blog status publish
    Route::get('/publish/status/ajax',[AjaxController::class,'maanPublishStatus'])->name('publish.status.ajax');
    //route theme color change
    Route::get('/publish/theme-color/ajax',[AjaxController::class,'maanPublishThemeColor'])->name('publish.theme-color.ajax');
});
Route::post('/presence/ping',[\App\Http\Controllers\Nahau\EngageController::class,'presencePing'])->middleware('throttle:60,1')->name('presence.ping');
Route::get('/subscribe/preferences/{token}',[\App\Http\Controllers\Nahau\FormController::class,'preferencesForm'])->name('nahau.newsletter.preferences');
Route::post('/subscribe/preferences/{token}',[\App\Http\Controllers\Nahau\FormController::class,'preferencesUpdate'])->middleware('throttle:15,1')->name('nahau.newsletter.preferences.update');
Route::get('/newsletter/track/open/{campaign}/{sub}',[\App\Http\Controllers\Nahau\FormController::class,'newsletterTrackOpen'])->whereNumber(['campaign','sub'])->name('nahau.newsletter.track.open');
Route::get('/newsletter/track/click/{campaign}/{sub}',[\App\Http\Controllers\Nahau\FormController::class,'newsletterTrackClick'])->whereNumber(['campaign','sub'])->name('nahau.newsletter.track.click');
Route::get('/inquiry/feedback/{token}/{rating}',[\App\Http\Controllers\Nahau\FormController::class,'inquiryFeedback'])->whereNumber('rating')->name('nahau.inquiry.feedback');
Route::post('/engage/{news}/beat',[\App\Http\Controllers\Nahau\EngageController::class,'beat'])->whereNumber('news')->middleware('throttle:60,1')->name('engage.beat');
Route::post('/engage/{news}/audio',[\App\Http\Controllers\Nahau\EngageController::class,'audioEvent'])->whereNumber('news')->middleware('throttle:60,1')->name('engage.audio');
Route::post('/engage/{news}/review',[\App\Http\Controllers\Nahau\EngageController::class,'review'])->whereNumber('news')->middleware(['auth:maanuser','throttle:20,1'])->name('engage.review');
//route maan user
// Old template reader pages now lead to the new reader area
Route::prefix('maanuser')->name('maanuser.')->group(function (){
    Route::get('/',fn()=>redirect()->route('account.dashboard'))->name('index');
    Route::get('/reporter',fn()=>redirect()->route('account.mine'))->name('reporter');
    Route::get('/post',fn()=>redirect()->route('account.mine'))->name('post');
});
// Reader area (signed-in readers only): same look as the admin panel
Route::prefix('account')->name('account.')->middleware(['auth:maanuser','adminlang'])->controller(\App\Http\Controllers\Nahau\AccountController::class)->group(function (){
    Route::get('/','dashboard')->name('dashboard');
    Route::get('lang/{lang}','lang')->whereIn('lang',['sw','en'])->name('lang');
    Route::get('my-stories/{id}','submission')->whereNumber('id')->name('submission');
    Route::get('my-stories/{id}/file','submissionFile')->whereNumber('id')->name('submission.file');
    Route::get('favourites','favourites')->name('favourites');
    Route::delete('favourites/{news}','favToggle')->whereNumber('news')->name('favourites.remove');
    Route::get('read-later','later')->name('later');
    Route::post('read-later/{news}','laterToggle')->whereNumber('news')->name('later.toggle');
    Route::get('history','history')->name('history');
    Route::get('following','follows')->name('follows');
    Route::post('following/{author}','followToggle')->whereNumber('author')->name('follows.toggle');
    Route::get('my-stories','mine')->name('mine');
    
    // Author Wattpad-style Story Studio & Workflow
    Route::get('story/new', 'storyCreate')->name('story.create');
    Route::get('story/{id}/edit', 'storyEdit')->whereNumber('id')->name('story.edit');
    Route::post('story/save-details', 'storySaveDetails')->name('story.saveDetails');
    Route::post('story/{id}/parts/new', 'partCreate')->whereNumber('id')->name('story.partCreate');
    Route::get('story/{id}/write/{partId}', 'partWrite')->whereNumber('id')->whereNumber('partId')->name('story.partWrite');
    Route::post('story/part/{partId}/save', 'partSave')->whereNumber('partId')->name('story.partSave');
    Route::post('story/part/{partId}/upload-image', 'partUploadImage')->whereNumber('partId')->name('story.partUploadImage');
    Route::post('story/part/{partId}/publish', 'partPublish')->whereNumber('partId')->name('story.partPublish');
    Route::delete('story/part/{partId}', 'partDelete')->whereNumber('partId')->name('story.partDelete');
    Route::delete('story/{id}', 'storyDelete')->whereNumber('id')->name('story.delete');
    Route::get('story/{id}/preview/{partId?}', 'storyReaderPreview')->whereNumber('id')->name('story.readerPreview');
    Route::get('notifications','notifications')->name('notifications');
    Route::get('notifications/open','notificationsOpen')->name('notifications.open');
    Route::post('notifications/read','notificationsRead')->name('notifications.read');
    Route::post('notifications/clear','notificationsClear')->name('notifications.clear');
    Route::get('profile','profile')->name('profile');
    Route::post('profile','profileSave')->name('profile.save');
    Route::post('password','password')->name('password');
});
Route::get('/sitemap.xml', function () {
    return response(\App\Services\SitemapBuilder::xml(), 200, ['Content-Type' => 'text/xml; charset=utf-8']);
});
Route::get('/sitemap', function () {
    return response(\App\Services\SitemapBuilder::xml(), 200, ['Content-Type' => 'text/xml; charset=utf-8']);
});

/*
 * Backward compatibility: the old installation served the project root as the web root,
 * so stored image paths / mobile app links look like /public/uploads/... or /public/frontend/...
 * Redirect those to the real location (public folder, or the media bucket on Laravel Cloud).
 */
Route::get('public/{path}', function (string $path) {
    return redirect()->to(str_starts_with($path, 'uploads/') ? media_url($path) : asset($path), 301);
})->where('path', '.*');
