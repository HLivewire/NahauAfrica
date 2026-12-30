<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Nahau\Audit;
use App\Nahau\Panel;
use App\Nahau\SiteContent;
use Illuminate\Http\Request;

/**
 * Administrator oversight for ALL public sections edited by Section Editor:
 * allows Administrator to Preview every section and Hide / Make Visible globally.
 */
class SiteSectionsAdminController extends Controller
{
    public function index()
    {
        abort_unless(Panel::isAdmin(), 403);

        $catalog = SiteContent::adminVisibilityCatalog();
        $sections = [];
        foreach ($catalog as $key => $meta) {
            $sections[] = [
                'key' => $key,
                'label' => $meta['label'],
                'group' => $meta['group'],
                'description' => $meta['description'],
                'preview_url' => $meta['preview_url'],
                'visible' => SiteContent::isSectionVisible($key),
            ];
        }

        return view('nahau-admin.site-sections', compact('sections'));
    }

    public function toggle(Request $r, string $key)
    {
        abort_unless(Panel::isAdmin(), 403);
        $catalog = SiteContent::adminVisibilityCatalog();
        abort_unless(isset($catalog[$key]), 404);

        $visible = $r->boolean('value');
        SiteContent::setSectionVisible($key, $visible);

        // Keep Explore Sections internal visible flag in sync too when toggled by Admin
        if ($key === 'explore_sections') {
            $ex = SiteContent::exploreSections();
            $ex['visible'] = $visible;
            SiteContent::put('explore_sections', $ex);
        }

        Audit::log('site_section_visibility', null, ($visible ? 'Visible' : 'Hidden') . ': ' . $catalog[$key]['label']);

        return response()->json([
            'ok' => true,
            'visible' => $visible,
            'message' => $catalog[$key]['label'] . ($visible ? ' is now visible on the site.' : ' is now hidden across the public site.'),
        ]);
    }
}
