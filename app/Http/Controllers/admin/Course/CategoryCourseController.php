<?php

namespace App\Http\Controllers\admin\Course;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryCourseRequest;
use App\Models\CategoryCourse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class CategoryCourseController extends Controller
{
    /** รายการ + ค้นหา (แสดงเฉพาะแถวหลัก/ภาษาไทย) */
    public function index(Request $request)
    {
        $filters = (array) $request->input('search', []);

        $query = CategoryCourse::query()
            ->active()
            ->main()
            ->with('translations');

        // ค้นชื่อได้ทั้งไทยและอังกฤษ
        if (filled($filters['cate_title'] ?? null)) {
            $keyword = '%' . $filters['cate_title'] . '%';
            $query->where(function ($q) use ($keyword) {
                $q->where('cate_title', 'ilike', $keyword)
                  ->orWhereHas('translations', fn ($t) => $t->where('cate_title', 'ilike', $keyword));
            });
        }

        if (filled($filters['cate_show'] ?? null)) {
            $query->where('cate_show', $filters['cate_show']);
        }

        $categoryCourses = $query->orderByDesc('cate_id')->paginate(20)->withQueryString();

        return view('admin.course.category-course.index', compact('categoryCourses', 'filters'));
    }

    public function create()
    {
        return view('admin.course.category-course.create', [
            'categoryCourse' => new CategoryCourse(),
            'en'             => new CategoryCourse(),
        ]);
    }

    public function store(CategoryCourseRequest $request)
    {
        $main = DB::transaction(function () use ($request) {
            $main = CategoryCourse::create($this->payload($request, 'th') + [
                'lang_id'   => CategoryCourse::LANG_TH,
                'parent_id' => CategoryCourse::NO_PARENT,
            ]);

            $this->syncEnglish($main, $request);

            return $main;
        });

        if ($request->hasFile('file')) {
            $this->saveImage($main, $request->file('file'));
        }

        return redirect()
            ->route('admin.category-course.show', $main)
            ->with('success', __('admin/category_course.saved'));
    }

    public function show(CategoryCourse $categoryCourse)
    {
        if (! $categoryCourse->isMain()) {
            return redirect()->route('admin.category-course.show', $categoryCourse->parent_id);
        }

        $categoryCourse->load('translations');

        return view('admin.course.category-course.show', [
            'categoryCourse' => $categoryCourse,
            'en'             => $categoryCourse->translation(CategoryCourse::LANG_EN),
        ]);
    }

    public function edit(CategoryCourse $categoryCourse)
    {
        if (! $categoryCourse->isMain()) {
            return redirect()->route('admin.category-course.edit', $categoryCourse->parent_id);
        }

        $categoryCourse->load('translations');

        return view('admin.course.category-course.edit', [
            'categoryCourse' => $categoryCourse,
            'en'             => $categoryCourse->translation(CategoryCourse::LANG_EN) ?? new CategoryCourse(),
        ]);
    }

    public function update(CategoryCourseRequest $request, CategoryCourse $categoryCourse)
    {
        abort_unless($categoryCourse->isMain(), 404);

        DB::transaction(function () use ($request, $categoryCourse) {
            $categoryCourse->update($this->payload($request, 'th'));
            $this->syncEnglish($categoryCourse, $request);
        });

        if ($request->hasFile('file')) {
            $this->saveImage($categoryCourse, $request->file('file'));
        }

        return redirect()
            ->route('admin.category-course.show', $categoryCourse)
            ->with('success', __('admin/category_course.updated_success'));
    }

    /** ลบแบบ soft: เปลี่ยน active เป็น n ทั้งแถวไทยและแถวอังกฤษ */
    public function destroy(Request $request, CategoryCourse $categoryCourse)
    {
        DB::transaction(function () use ($categoryCourse) {
            $categoryCourse->translations()->update([
                'active'    => 'n',
                'update_by' => auth()->id(),
            ]);
            $categoryCourse->update(['active' => 'n']);
        });

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect($request->input('returnUrl', route('admin.category-course.index')))
            ->with('success', __('admin/category_course.deleted'));
    }

    /* ======================================================== */

    /** รวมฟิลด์ร่วม + ฟิลด์ของภาษาที่ระบุ */
    private function payload(CategoryCourseRequest $request, string $lang): array
    {
        return array_merge(
            $request->safe()->only(CategoryCourse::SHARED_FIELDS),
            Arr::only($request->validated($lang, []) ?? [], CategoryCourse::LANG_FIELDS)
        );
    }

    /**
     * สร้าง/แก้ไขแถวภาษาอังกฤษ
     * - กรอกชื่ออังกฤษ  → สร้างหรืออัปเดต
     * - เว้นว่างชื่ออังกฤษ → ถ้ามีอยู่เดิม ปิดแถวนั้น (active = n)
     */
    private function syncEnglish(CategoryCourse $main, CategoryCourseRequest $request): void
    {
        $en = $main->translations()->where('lang_id', CategoryCourse::LANG_EN)->first();

        if (filled($request->input('en.cate_title'))) {
            $en ??= new CategoryCourse();
            $en->forceFill($this->payload($request, 'en') + [
                'lang_id'    => CategoryCourse::LANG_EN,
                'parent_id'  => $main->cate_id,
                'cate_image' => $main->cate_image,
            ])->save();
        } elseif ($en) {
            $en->update(['active' => 'n']);
        }
    }

    /**
     * แทน Yush + phpThumb: เก็บ original / small (110) / thumb (240)
     * โครงสร้าง: public/uploads/categorycourse/{cate_id แถวไทย}/{original|small|thumb}/{file}
     */
    private function saveImage(CategoryCourse $main, UploadedFile $file): void
    {
        $fileName = now()->format('dmYHis') . '_Picture.' . $file->guessExtension();
        $baseDir  = $main->imageDir();
        $oldPic   = $main->cate_image;

        foreach (CategoryCourse::IMAGE_SIZES as $size) {
            File::ensureDirectoryExists("{$baseDir}/{$size}");
        }

        $file->move("{$baseDir}/original", $fileName);
        $originalPath = "{$baseDir}/original/{$fileName}";

        $manager = new ImageManager(new Driver());
        $manager->read($originalPath)->scaleDown(110, 110)->save("{$baseDir}/small/{$fileName}");
        $manager->read($originalPath)->scaleDown(240, 240)->save("{$baseDir}/thumb/{$fileName}");

        // อัปเดตทั้งแถวไทยและแถวอังกฤษให้ใช้รูปเดียวกัน
        $main->forceFill(['cate_image' => $fileName])->save();
        $main->translations()->update(['cate_image' => $fileName]);

        if ($oldPic && $oldPic !== $fileName) {
            foreach (CategoryCourse::IMAGE_SIZES as $size) {
                File::delete("{$baseDir}/{$size}/{$oldPic}");
            }
        }
    }
}
