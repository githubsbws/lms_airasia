<?php

use App\Http\Controllers\admin\AdminController;
use App\Http\Controllers\admin\UserManageController;
use App\Http\Controllers\admin\PermissionController;
use App\Http\Controllers\admin\HowtoController;
use App\Http\Controllers\admin\FaqController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HowToFrontController;
use App\Http\Controllers\FaqFrontController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\course\CategoryCourseController;
use App\Http\Controllers\admin\Course\CourseOnlineController;
use App\Http\Controllers\admin\Course\LessonController;
use App\Http\Controllers\admin\Course\LessonFileController;
use App\Http\Controllers\admin\Exam\CourseExamController;
use App\Http\Controllers\admin\Exam\LessonExamController;
use App\Models\Coursegrouptesting;
use App\Models\Grouptesting;
use App\Http\Controllers\admin\Reset\ResetActionController;
use App\Http\Controllers\admin\Reset\ResetListController;
use App\Http\Controllers\admin\Report\ClosedScheduleController;
use App\Http\Controllers\admin\Report\CourseOverviewController;
use App\Http\Controllers\admin\Report\DeviceReportController;
use App\Http\Controllers\admin\Report\LearnerReportController;
use App\Http\Controllers\admin\Report\PrePostTestReportController;
use App\Http\Controllers\admin\Member\MemberController;
use App\Http\Controllers\admin\Member\MemberListController;
use App\Http\Controllers\admin\Tracking\TrackingController;

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
|
| Login ใช้ modal เดียวที่ header (ไม่มีหน้าแยก) — เข้าหน้า admin ได้ผ่าน
| เมนูย่อยหลัง login แล้วเท่านั้น (ดู design.md หัวข้อ 2)
|
*/
Route::post('/login', [LoginController::class, 'login'])->name('login');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| Frontend (ฝั่ง User)
|--------------------------------------------------------------------------
|
| แปลงมาจาก lms-airasia-html/*.php (UI ที่ทีม Frontend ทำไว้)
| ตอนนี้เป็น static view ก่อน (ยังไม่ผูก database/model จริง)
|
*/

Route::get('/', function () {
    return view('frontend.index');
})->name('home');

Route::get('/course', function () {
    return view('frontend.course');
})->name('course.index');

Route::get('/course/detail', function () {
    return view('frontend.course-detail');
})->name('course.detail');

Route::get('/course/exam', function () {
    return view('frontend.course-exam');
})->name('course.exam');

Route::get('/final-exam', function () {
    return view('frontend.final-exam');
})->name('exam.final');

Route::get('/exam', function () {
    return view('frontend.exam');
})->name('exam.test');

Route::get('/result', function () {
    return view('frontend.result');
})->name('exam.result');

Route::get('/document', function () {
    return view('frontend.document');
})->name('document.index');

Route::get('/how-to-use', [HowToFrontController::class, 'index'])->name('how-to-use');

Route::get('/faq', [FaqFrontController::class, 'index'])->name('faq');

Route::get('/contact', function () {
    return view('frontend.contact');
})->name('contact');

// สลับภาษา (th/en) — เก็บค่าไว้ใน session แล้ว redirect กลับหน้าเดิม
Route::get('/lang/{locale}', function (string $locale) {
    if (in_array($locale, ['th', 'en'], true)) {
        session(['locale' => $locale]);
    }

    return redirect()->back();
})->name('lang.switch');

/*
|--------------------------------------------------------------------------
| Admin (หลังบ้าน)
|--------------------------------------------------------------------------
|
| หมายเหตุ: ถ้าใช้ Filament v5 เป็น admin panel จริง route กลุ่มนี้จะถูก
| แทนที่ด้วย Filament ที่ mount /admin เอง (ดู design.md หัวข้อ 1)
|
*/
Route::prefix('admin')->middleware(['auth', 'ensureIsAdmin'])->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('admin.home');

    Route::get('permission',[PermissionController::class, 'index'])->name('admin.permission');

        Route::resource('category-course', CategoryCourseController::class)
        ->parameters(['category-course' => 'categoryCourse'])
        ->names('admin.category-course');
});

Route::middleware(['auth', 'ensureIsAdmin'])->prefix('admin')->name('admin.')->group(function () {
    Route::controller(CourseOnlineController::class)
        ->prefix('course-online')
        ->name('course-online.')
        ->where([
            'course' => '[0-9]+',
            'manage' => '[0-9]+',
            'courseId' => '[0-9]+',
            'userId' => '[0-9]+',
        ])
        ->group(function () {
            // หลักสูตร
            Route::get('/', 'index')->name('index');                                   // index
            Route::get('/create', 'create')->name('create');                           // create (GET)
            Route::post('/', 'store')->name('store');                                  // create (POST)
            Route::get('/{course}', 'show')->name('show');                             // view
            Route::get('/{course}/edit', 'edit')->name('edit');                        // update (GET)
            Route::put('/{course}', 'update')->name('update');                         // update (POST)
            Route::delete('/{course}', 'destroy')->name('destroy');                    // delete
            Route::delete('/', 'multiDestroy')->name('multi-destroy');                 // MultiDelete
            Route::patch('/{course}/status', 'toggleStatus')->name('toggle-status');   // active
            Route::post('/sequence', 'sequence')->name('sequence');                    // sequence
            Route::get('/category-courses', 'categoryCourses')->name('category-courses'); // courseAjax

            // จัดเรียงบทเรียน
            Route::get('/{course}/lessons/sort', 'sortLessons')->name('lessons.sort');         // sortLesson
            Route::post('/{course}/lessons/sort', 'saveLessonOrder')->name('lessons.save-order'); // save_categories

            // ชุดข้อสอบ (type = course)
            Route::get('/{course}/exams', 'exams')->name('exams');                             // formcourse (GET)
            Route::post('/{course}/exams', 'storeExam')->name('exams.store');                  // formcourse (POST)
            Route::delete('/{course}/exams', 'multiDestroyExam')->name('exams.multi-destroy'); // Coursemanage/MultiDelete
            Route::get('/exams/{manage}/edit', 'editExam')->name('exams.edit');                // updatecourse (GET)
            Route::put('/exams/{manage}', 'updateExam')->name('exams.update');                 // updatecourse (POST)
            Route::delete('/exams/{manage}', 'destroyExam')->name('exams.destroy');            // Coursemanage/delete


            // ใบประกาศ PDF ?style=1 = สองผู้ลงนาม
            Route::get('/certificate/{courseId}/{userId}', 'certificate')->name('certificate'); // printPDF
        });

    // บทเรียน — อยู่ในกลุ่มนี้แล้ว จึงใส่แค่ prefix 'lessons' / name 'lessons.'
    // (กลุ่มนอกเติม /admin และ admin. ให้เอง → /admin/lessons, admin.lessons.*)
    Route::prefix('lessons')
        ->name('lessons.')
        ->whereNumber(['lesson', 'manage', 'id'])
        ->group(function () {
            // ไฟล์ (อัปโหลด / ดาวน์โหลด / เปลี่ยนชื่อ / ลบ / แปลงสไลด์)
            Route::controller(LessonFileController::class)
                ->whereIn('kind', ['video', 'pdf', 'doc', 'scorm'])
                ->group(function () {
                    Route::post('/uploads/{kind}', 'upload')->name('uploads.store');
                    Route::get('/files/{kind}/{id}/download', 'download')->name('files.download');
                    Route::patch('/files/{kind}/{id}', 'rename')->name('files.rename');
                    Route::delete('/files/{kind}/{id}', 'destroy')->name('files.destroy');
                    Route::post('/files/pdf/{id}/slides', 'slides')->name('files.slides');
                });

            Route::controller(LessonController::class)->group(function () {
                // ชุดข้อสอบ — {type} = pre (ก่อนเรียน) | post (หลังเรียน)
                Route::whereIn('type', ['pre', 'post'])->group(function () {
                    Route::get('/{lesson}/exams/{type}', 'exams')->name('exams');
                    Route::post('/{lesson}/exams/{type}', 'storeExam')->name('exams.store');
                    Route::delete('/{lesson}/exams/{type}', 'multiDestroyExam')->name('exams.multi-destroy');
                });
                Route::get('/exams/{manage}/edit', 'editExam')->name('exams.edit');
                Route::put('/exams/{manage}', 'updateExam')->name('exams.update');
                Route::delete('/exams/{manage}', 'destroyExam')->name('exams.destroy');

                // บทเรียน
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::delete('/', 'multiDestroy')->name('multi-destroy');
                Route::get('/{lesson}', 'show')->name('show');
                Route::get('/{lesson}/edit', 'edit')->name('edit');
                Route::put('/{lesson}', 'update')->name('update');
                Route::delete('/{lesson}', 'destroy')->name('destroy');
            });
        });

    // ชุดข้อสอบบทเรียน (EX-01…EX-07) — อยู่ในกลุ่มนี้แล้ว จึงใส่แค่ prefix 'lesson-exams' / name 'lesson-exams.'
    // (กลุ่มนอกเติม /admin และ admin. ให้เอง → /admin/lesson-exams, admin.lesson-exams.*)
    Route::prefix('lesson-exams')
        ->name('lesson-exams.')
        ->controller(LessonExamController::class)
        ->whereNumber('lessonExam')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::delete('/', 'multiDestroy')->name('multi-destroy');
            Route::get('/{lessonExam}', 'show')->name('show');
            Route::get('/{lessonExam}/edit', 'edit')->name('edit');
            Route::put('/{lessonExam}', 'update')->name('update');
            Route::delete('/{lessonExam}', 'destroy')->name('destroy');
        });

    // ชุดข้อสอบหลักสูตร (EX-08…EX-14) → /admin/course-exams, admin.course-exams.*
    Route::prefix('course-exams')
        ->name('course-exams.')
        ->controller(CourseExamController::class)
        ->whereNumber('courseExam')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::delete('/', 'multiDestroy')->name('multi-destroy');
            Route::get('/{courseExam}', 'show')->name('show');
            Route::get('/{courseExam}/edit', 'edit')->name('edit');
            Route::put('/{courseExam}', 'update')->name('update');
            Route::delete('/{courseExam}', 'destroy')->name('destroy');
        });
});

// ชุดข้อสอบที่ถูกลบแล้ว (active = 'n') หรือเป็นแถวภาษาอื่นของ Yii → 404 (ใช้กับ {lessonExam} / {courseExam} ด้านบน)
Route::bind('lessonExam', fn (string $value) => Grouptesting::query()->active()->roots()->findOrFail((int) $value));
Route::bind('courseExam', fn (string $value) => Coursegrouptesting::query()->active()->findOrFail((int) $value));

Route::middleware(['auth', 'ensureIsAdmin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // ---- คัดลอกตั้งแต่บรรทัดนี้ ----
        Route::prefix('reset')->name('reset.')->group(function () {
            // หน้ารายชื่อ 3 แบบ (เมนูย่อย)
            Route::get('courses', [ResetListController::class, 'courses'])->name('courses');       // แบบที่ 1 รายวิชา
            Route::get('schedules', [ResetListController::class, 'schedules'])->name('schedules'); // แบบที่ 2 schedule
            Route::get('users', [ResetListController::class, 'users'])->name('users');             // แบบที่ 3 รายบุคคล

            // หน้าต่าง Reset รายคน ({user} = users.id)
            Route::get('users/{user}/learn', [ResetActionController::class, 'learnOptions'])
                ->whereNumber('user')->name('users.learn-options');
            Route::post('users/{user}/learn', [ResetActionController::class, 'resetLearn'])
                ->whereNumber('user')->name('users.learn');
            Route::get('users/{user}/exam', [ResetActionController::class, 'examOptions'])
                ->whereNumber('user')->name('users.exam-options');
            Route::post('users/{user}/exam', [ResetActionController::class, 'resetExam'])
                ->whereNumber('user')->name('users.exam');
            Route::get('users/{user}/history', [ResetActionController::class, 'history'])
                ->whereNumber('user')->name('users.history');
        });
        // ---- ถึงบรรทัดนี้ ----

});

Route::middleware(['auth', 'ensureIsAdmin'])->prefix('admin')->name('admin.')->group(function () {

    // ---------- คัดลอกตั้งแต่บรรทัดนี้ ----------
    Route::prefix('reports')->name('reports.')->group(function () {
        // รายงานผู้เรียนตามรายหลักสูตร (Yii: report/ByCourse)
        Route::get('by-course', [LearnerReportController::class, 'byCourse'])->name('by-course');
        Route::get('by-course/export/{format}', [LearnerReportController::class, 'exportByCourse'])
            ->whereIn('format', ['excel', 'pdf'])->name('by-course.export');

        // รายงานผู้เรียนตามหัวข้อวิชา (Yii: report/ByLesson)
        Route::get('by-lesson', [LearnerReportController::class, 'byLesson'])->name('by-lesson');
        Route::get('by-lesson/export/{format}', [LearnerReportController::class, 'exportByLesson'])
            ->whereIn('format', ['excel', 'pdf'])->name('by-lesson.export');

        // รายงานผู้เรียนรายบุคคล (Yii: report/ByUser)
        Route::get('by-user', [LearnerReportController::class, 'byUser'])->name('by-user');
        Route::get('by-user/export/{format}', [LearnerReportController::class, 'exportByUser'])
            ->whereIn('format', ['excel', 'pdf'])->name('by-user.export');

        // รายงานผลการสอบก่อนเรียนและหลังเรียน (Yii: report/BeforAndAfter)
        Route::get('pre-post-test', [PrePostTestReportController::class, 'index'])->name('pre-post-test');
        Route::get('pre-post-test/export/{format}', [PrePostTestReportController::class, 'export'])
            ->whereIn('format', ['excel', 'pdf'])->name('pre-post-test.export');

        // รายงานการเข้าใช้งานผ่านอุปกรณ์ต่าง ๆ (Yii: report/ByPlatform)
        Route::get('devices', DeviceReportController::class)->name('devices');

        // รายงานภาพรวมของหลักสูตร — Schedule ที่กำลังเปิด (Yii: report/AttendPrint + หน้ารายชื่อเมื่อกดตัวเลข)
        Route::get('course-overview', [CourseOverviewController::class, 'index'])->name('overview');
        Route::get('course-overview/export/{format}', [CourseOverviewController::class, 'export'])
            ->whereIn('format', ['excel', 'pdf'])->name('overview.export');
        Route::get('course-overview/people', [CourseOverviewController::class, 'people'])->name('overview.people');
        Route::get('course-overview/people/export/{format}', [CourseOverviewController::class, 'exportPeople'])
            ->whereIn('format', ['excel', 'pdf'])->name('overview.people.export');

        // รายงานภาพรวมของหลักสูตร — Schedule ที่ปิดแล้ว (Yii: report/AttendPrintBack)
        Route::get('closed-schedules', [ClosedScheduleController::class, 'index'])->name('closed');
        Route::get('closed-schedules/export/{format}', [ClosedScheduleController::class, 'export'])
            ->whereIn('format', ['excel', 'pdf'])->name('closed.export');
        Route::get('closed-schedules/people', [ClosedScheduleController::class, 'people'])->name('closed.people');
        Route::get('closed-schedules/people/export/{format}', [ClosedScheduleController::class, 'exportPeople'])
            ->whereIn('format', ['excel', 'pdf'])->name('closed.people.export');
    });
    // ---------- ถึงบรรทัดนี้ ----------

});

Route::middleware(['web', 'auth', 'ensureIsAdmin'])->prefix('admin')->name('admin.')->group(function () {

    // ===== คัดลอกตั้งแต่บรรทัดนี้ =====
    Route::prefix('members')->name('members.')->group(function () {
        // MB-05 / MB-06 / MB-01 ตารางรายชื่อ
        Route::get('/', [MemberListController::class, 'general'])->name('index');
        Route::get('/admins', [MemberListController::class, 'admins'])->name('admins');
        Route::get('/pending', [MemberListController::class, 'pending'])->name('pending');
        // MB-08 Export (general | admins)
        Route::get('/export/{list}', [MemberListController::class, 'export'])
            ->whereIn('list', ['general', 'admins'])->name('export');

        // MB-03 / MB-04 เพิ่มสมาชิก
        Route::get('/create', [MemberController::class, 'create'])->name('create');
        Route::post('/', [MemberController::class, 'store'])->name('store');

        // MB-09 / MB-10 / MB-11 / MB-02
        Route::get('/{member}', [MemberController::class, 'show'])->whereNumber('member')->name('show');
        Route::get('/{member}/edit', [MemberController::class, 'edit'])->whereNumber('member')->name('edit');
        Route::put('/{member}', [MemberController::class, 'update'])->whereNumber('member')->name('update');
        Route::delete('/{member}', [MemberController::class, 'destroy'])->whereNumber('member')->name('destroy');
        Route::post('/{member}/approve', [MemberController::class, 'approve'])->whereNumber('member')->name('approve');
    });
    // ===== ถึงบรรทัดนี้ =====

});

Route::middleware(['auth', 'ensureIsAdmin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // ---- คัดลอกตั้งแต่บรรทัดนี้ ----
        Route::prefix('tracking')->name('tracking.')->group(function () {
            Route::get('/', [TrackingController::class, 'index'])->name('index');
            Route::get('/{userId}/courses/{courseId}', [TrackingController::class, 'show'])
                ->whereNumber(['userId', 'courseId'])
                ->name('show');
        });
        // ---- ถึงบรรทัดนี้ ----
    });