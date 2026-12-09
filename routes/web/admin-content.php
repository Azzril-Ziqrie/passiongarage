<?php

declare(strict_types=1);

/*
| Admin: dashboard, login/logout, konten storefront (hero, homepage media, blog, lookbook,
| announcement, site lock, free shipping), analytics, email campaign.
| URL halaman sama dengan versi lama tanpa .php (GET /admin/x.php → 301 /admin/x lewat middleware LegacyPhpRedirect).
| Halaman lama yang memproses beberapa aksi lewat field "action" dipecah ke URL POST terpisah.
*/

use App\Http\Controllers\Admin\Content;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.content.')->group(function (): void {
    // Login & logout — tanpa middleware admin.auth
    Route::get('/login', Content\ShowAdminLoginController::class)->name('login');
    Route::post('/login', Content\AdminLoginController::class)->name('login.attempt');
    Route::get('/logout', Content\AdminLogoutController::class)->name('logout');

    Route::middleware('admin.auth')->group(function (): void {
        // Dashboard (+ ganti password)
        Route::get('/', Content\ShowDashboardController::class)->name('home');
        Route::get('/dashboard', Content\ShowDashboardController::class)->name('dashboard');
        Route::post('/dashboard', Content\ChangePasswordController::class)->name('password');

        // Hero banner
        Route::get('/dashboard-hero', Content\ShowHeroSlidesController::class)->name('hero');
        Route::post('/dashboard-hero', Content\CreateHeroSlideController::class)->name('hero.create');
        Route::post('/dashboard-hero/update', Content\UpdateHeroSlideController::class)->name('hero.update');
        Route::post('/dashboard-hero/delete', Content\DeleteHeroSlideController::class)->name('hero.delete');
        Route::post('/dashboard-hero/toggle', Content\ToggleHeroSlideController::class)->name('hero.toggle');

        // Homepage media
        Route::get('/dashboard-home-media', Content\ShowHomeMediaController::class)->name('home-media');
        Route::post('/dashboard-home-media', Content\CreateHomeMediaController::class)->name('home-media.create');
        Route::post('/dashboard-home-media/update', Content\UpdateHomeMediaController::class)->name('home-media.update');
        Route::post('/dashboard-home-media/delete', Content\DeleteHomeMediaController::class)->name('home-media.delete');
        Route::post('/dashboard-home-media/toggle', Content\ToggleHomeMediaController::class)->name('home-media.toggle');

        // Blogs
        Route::get('/dashboard-blogs', Content\ShowBlogsController::class)->name('blogs');
        Route::post('/dashboard-blogs', Content\CreateBlogController::class)->name('blogs.create');
        Route::post('/dashboard-blogs/update', Content\UpdateBlogController::class)->name('blogs.update');
        Route::post('/dashboard-blogs/delete', Content\DeleteBlogController::class)->name('blogs.delete');
        Route::post('/dashboard-blogs/delete-gallery', Content\DeleteBlogGalleryImageController::class)->name('blogs.delete-gallery');

        // Lookbook
        Route::get('/lookbook', Content\ShowLookbookController::class)->name('lookbook');
        Route::post('/lookbook', Content\UploadLookbookPhotosController::class)->name('lookbook.upload');
        Route::post('/lookbook/year-title', Content\SaveLookbookYearTitleController::class)->name('lookbook.year-title');
        Route::post('/lookbook/delete', Content\DeleteLookbookPhotoController::class)->name('lookbook.delete');
        Route::post('/lookbook/toggle', Content\ToggleLookbookPhotoController::class)->name('lookbook.toggle');

        Route::post('/dashboard-home-media/community', Content\SaveCommunitySettingsController::class)->name('home-media.community');

        // Pengaturan storefront
        Route::get('/dashboard-announcement', Content\ShowAnnouncementController::class)->name('announcement');
        Route::post('/dashboard-announcement', Content\SaveAnnouncementController::class)->name('announcement.save');
        Route::get('/dashboard-site-lock', Content\ShowSiteLockController::class)->name('site-lock');
        Route::post('/dashboard-site-lock', Content\SaveSiteLockController::class)->name('site-lock.save');
        Route::get('/dashboard-free-shipping', Content\ShowFreeShippingController::class)->name('free-shipping');
        Route::post('/dashboard-free-shipping', Content\SaveFreeShippingController::class)->name('free-shipping.save');

        Route::get('/dashboard-community', Content\ShowCommunityController::class)->name('community');
        Route::get('/dashboard-navbar', Content\ShowNavbarController::class)->name('navbar');
        Route::post('/dashboard-navbar', Content\SaveNavbarController::class)->name('navbar.save');
        Route::get('/dashboard-links', Content\ShowLinkPageController::class)->name('links');
        Route::post('/dashboard-links', Content\SaveLinkPageController::class)->name('links.save');

        // Analytics & email campaign
        Route::get('/dashboard-analytics', Content\ShowAnalyticsController::class)->name('analytics');
        Route::get('/campaign-email', Content\ShowCampaignEmailController::class)->name('campaign');
        Route::post('/campaign-email', Content\SendCampaignBatchController::class)->name('campaign.send');
    });
});
