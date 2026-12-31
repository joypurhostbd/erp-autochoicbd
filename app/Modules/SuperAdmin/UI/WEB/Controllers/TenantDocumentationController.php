<?php

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Services\TenantDocumentationRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TenantDocumentationController extends Controller
{
    public function __construct(
        private TenantDocumentationRegistry $registry
    ) {}

    public function index(Request $request)
    {
        $user = Auth::user();
        $sections = $this->registry->visibleSectionsFor($user);

        if ($sections === []) {
            abort(403, 'You do not have permission to view documentation.');
        }

        $activeSection = $request->query('section');
        if ($activeSection && ! $this->registry->canAccess($user, $activeSection)) {
            abort(403, 'You do not have permission to view this documentation section.');
        }

        return view('tenant.documentation.index', [
            'sections' => $sections,
            'activeSection' => $activeSection,
        ]);
    }

    public function show(string $section)
    {
        $user = Auth::user();

        if (! $this->registry->canAccess($user, $section)) {
            abort(403, 'You do not have permission to view this documentation section.');
        }

        $sections = $this->registry->visibleSectionsFor($user);

        return view('tenant.documentation.index', [
            'sections' => $sections,
            'activeSection' => $section,
        ]);
    }
}
