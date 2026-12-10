<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\ExamManageController;
use App\Http\Controllers\AcademicAdminController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\ReportController;

Route::get('/', fn () => view('home'))->name('home');
Route::get('/login', [AuthController::class, 'adminLogin'])->name('login');
Route::post('/login', [AuthController::class, 'adminAuthenticate'])->middleware('throttle:10,1')->name('admin.authenticate');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/student/login', [AuthController::class, 'studentLogin'])->name('student.login');
Route::post('/student/login', [AuthController::class, 'studentAuthenticate'])->middleware('throttle:20,1')->name('student.authenticate');
Route::get('/student/register', [AuthController::class, 'studentRegisterForm'])->name('student.register');
Route::post('/student/register', [AuthController::class, 'studentRegister'])->name('student.register.store');
Route::post('/student/logout', [AuthController::class, 'studentLogout'])->name('student.logout');

// ---- Teacher login (public) ----
Route::get('/teacher/login', [TeacherController::class, 'loginForm'])->name('teacher.login');
Route::post('/teacher/login', [TeacherController::class, 'login'])->middleware('throttle:15,1')->name('teacher.authenticate');
Route::post('/teacher/logout', [TeacherController::class, 'logout'])->name('teacher.logout');

Route::middleware(\App\Http\Middleware\AdminAuth::class)->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/password/change', [AdminController::class, 'passwordForm'])->name('password.edit');
    Route::put('/password/change', [AdminController::class, 'updatePassword'])->name('password.update');
    Route::get('/classes', [AdminController::class, 'classes'])->name('classes');
    Route::post('/classes', [AdminController::class, 'storeClass'])->name('classes.store');
    Route::get('/students', [AdminController::class, 'students'])->name('students');
    Route::post('/students', [AdminController::class, 'storeStudent'])->name('students.store');
    Route::delete('/students/{student}', [AdminController::class, 'deleteStudent'])->name('students.delete');
    Route::post('/students/{student}/reset', [AdminController::class, 'resetStudentPassword'])->name('students.reset');
    // Teachers, subjects per class, terms
    Route::get('/teachers', [AcademicAdminController::class, 'teachers'])->name('teachers');
    Route::post('/teachers', [AcademicAdminController::class, 'storeTeacher'])->name('teachers.store');
    Route::get('/teachers/{teacher}', [AcademicAdminController::class, 'manageTeacher'])->name('teachers.manage');
    Route::post('/teachers/{teacher}/class', [AcademicAdminController::class, 'setClassTeacher'])->name('teachers.setclass');
    Route::delete('/teachers/{teacher}/class/{schoolClass}', [AcademicAdminController::class, 'removeClassTeacher'])->name('teachers.removeclass');
    Route::post('/teachers/{teacher}/assign', [AcademicAdminController::class, 'assign'])->name('teachers.assign');
    Route::delete('/assignments/{assignment}', [AcademicAdminController::class, 'unassign'])->name('assignments.delete');
    Route::post('/teachers/{teacher}/reset', [AcademicAdminController::class, 'resetTeacherPassword'])->name('teachers.reset');
    Route::delete('/teachers/{teacher}', [AcademicAdminController::class, 'deleteTeacher'])->name('teachers.delete');
    Route::get('/class-subjects', [AcademicAdminController::class, 'classSubjects'])->name('classsubjects');
    Route::post('/class-subjects/{schoolClass}', [AcademicAdminController::class, 'saveClassSubjects'])->name('classsubjects.save');
    Route::post('/class-subjects/{schoolClass}/defaults', [AcademicAdminController::class, 'applyLevelDefaults'])->name('classsubjects.defaults');
    Route::get('/terms', [AcademicAdminController::class, 'terms'])->name('terms');
    Route::post('/terms', [AcademicAdminController::class, 'storeTerm'])->name('terms.store');
    Route::post('/terms/{term}/current', [AcademicAdminController::class, 'makeCurrent'])->name('terms.current');
    Route::post('/terms/{term}/days', [AcademicAdminController::class, 'setDays'])->name('terms.days');
    Route::post('/terms/{term}/lock', [AcademicAdminController::class, 'toggleLock'])->name('terms.lock');
    // Broadsheet and report cards
    Route::get('/broadsheet', [ReportController::class, 'broadsheet'])->name('broadsheet');
    Route::get('/cards', [ReportController::class, 'cards'])->name('cards');
    Route::get('/card/{student}', [ReportController::class, 'card'])->name('card');
    Route::get('/remarks', [ReportController::class, 'remarks'])->name('remarks');
    Route::post('/remarks', [ReportController::class, 'saveRemarks'])->name('remarks.save');
    Route::get('/ratings/{student}', [ReportController::class, 'ratings'])->name('ratings');
    Route::post('/ratings/{student}', [ReportController::class, 'saveRatings'])->name('ratings.save');
    Route::post('/ratings-default', [ReportController::class, 'defaultRatings'])->name('ratings.default');
    Route::get('/fees', [AcademicAdminController::class, 'fees'])->name('fees');
    Route::post('/fees', [AcademicAdminController::class, 'saveFees'])->name('fees.save');
    Route::get('/mark-sheets', [AdminController::class, 'markSheets'])->name('marksheets');
    Route::get('/mark-sheets/{schoolClass}/{subject}/template', [TeacherController::class, 'adminMarksTemplate'])->name('sheet.template');
    Route::get('/mark-sheets/{schoolClass}/{subject}/import', [TeacherController::class, 'adminMarksImportForm'])->name('sheet.import');
    Route::post('/mark-sheets/{schoolClass}/{subject}/import/preview', [TeacherController::class, 'adminMarksImportPreview'])->name('sheet.import.preview');
    Route::post('/mark-sheets/{schoolClass}/{subject}/import/confirm', [TeacherController::class, 'adminMarksImportConfirm'])->name('sheet.import.confirm');
    Route::get('/mark-sheets/{schoolClass}/{subject}', [TeacherController::class, 'adminSheet'])->name('sheet');
    Route::post('/mark-sheets/{schoolClass}/{subject}', [TeacherController::class, 'adminSaveSheet'])->name('sheet.save');
    Route::post('/mark-sheets/{schoolClass}/{subject}/cbt', [TeacherController::class, 'adminImportCbt'])->name('sheet.cbt');
    Route::post('/mark-sheets/{schoolClass}/{subject}/cbt/{exam}/theory', [TeacherController::class, 'adminSaveCbtTheory'])->name('sheet.cbt.theory');
    // Exam / question management
    Route::post('/exams/{exam}/publish', [ExamManageController::class, 'togglePublish'])->name('exams.publish');
    Route::get('/exams/{exam}/edit', [ExamManageController::class, 'editExam'])->name('exams.edit');
    Route::put('/exams/{exam}', [ExamManageController::class, 'updateExam'])->name('exams.update');
    Route::delete('/exams/{exam}', [ExamManageController::class, 'deleteExam'])->name('exams.delete');
    Route::get('/objective/{question}/edit', [ExamManageController::class, 'editObjective'])->name('objective.edit');
    Route::put('/objective/{question}', [ExamManageController::class, 'updateObjective'])->name('objective.update');
    Route::delete('/objective/{question}', [ExamManageController::class, 'deleteObjective'])->name('objective.delete');
    Route::post('/objective/{question}/restore', [ExamManageController::class, 'restoreObjective'])->name('objective.restore');
    Route::get('/theory/{question}/edit', [ExamManageController::class, 'editTheory'])->name('theory.edit');
    Route::put('/theory/{question}', [ExamManageController::class, 'updateTheory'])->name('theory.update');
    Route::delete('/theory/{question}', [ExamManageController::class, 'deleteTheory'])->name('theory.delete');
    // CSV imports (upload -> preview -> confirm)
    Route::get('/import/students', [ImportController::class, 'studentsForm'])->name('import.students');
    Route::get('/import/students/template', [ImportController::class, 'studentsTemplate'])->name('import.students.template');
    Route::post('/import/students/preview', [ImportController::class, 'studentsPreview'])->name('import.students.preview');
    Route::post('/import/students/confirm', [ImportController::class, 'studentsConfirm'])->name('import.students.confirm');
    Route::get('/import/slips', [ImportController::class, 'slips'])->name('import.slips');
    Route::get('/exams/{exam}/import', [ImportController::class, 'questionsForm'])->name('import.questions');
    Route::get('/import/questions/template', [ImportController::class, 'questionsTemplate'])->name('import.questions.template');
    Route::post('/exams/{exam}/import/preview', [ImportController::class, 'questionsPreview'])->name('import.questions.preview');
    Route::post('/exams/{exam}/import/confirm', [ImportController::class, 'questionsConfirm'])->name('import.questions.confirm');
    Route::get('/exams/{exam}/import-theory', [ImportController::class, 'theoryQuestionsForm'])->name('import.theory');
    Route::get('/import/theory/template', [ImportController::class, 'theoryQuestionsTemplate'])->name('import.theory.template');
    Route::post('/exams/{exam}/import-theory/preview', [ImportController::class, 'theoryQuestionsPreview'])->name('import.theory.preview');
    Route::post('/exams/{exam}/import-theory/confirm', [ImportController::class, 'theoryQuestionsConfirm'])->name('import.theory.confirm');
    Route::get('/subjects', [AdminController::class, 'subjects'])->name('subjects');
    Route::post('/subjects', [AdminController::class, 'storeSubject'])->name('subjects.store');
    Route::get('/exams', [AdminController::class, 'exams'])->name('exams');
    Route::post('/exams', [AdminController::class, 'storeExam'])->name('exams.store');
    Route::get('/exams/{exam}/questions', [AdminController::class, 'questions'])->name('questions');
    Route::post('/exams/{exam}/objective', [AdminController::class, 'storeObjective'])->name('objective.store');
    Route::post('/exams/{exam}/theory', [AdminController::class, 'storeTheory'])->name('theory.store');
    Route::get('/exams/{exam}/marks/import', [ImportController::class, 'theoryMarksForm'])->name('import.theory-marks');
    Route::get('/exams/{exam}/marks/template', [ImportController::class, 'theoryMarksTemplate'])->name('import.theory-marks.template');
    Route::post('/exams/{exam}/marks/import/preview', [ImportController::class, 'theoryMarksPreview'])->name('import.theory-marks.preview');
    Route::post('/exams/{exam}/marks/import/confirm', [ImportController::class, 'theoryMarksConfirm'])->name('import.theory-marks.confirm');
    Route::get('/exams/{exam}/marks', [AdminController::class, 'marks'])->name('marks');
    Route::post('/exams/{exam}/marks', [AdminController::class, 'saveMarks'])->name('marks.save');
    Route::get('/results', [AdminController::class, 'results'])->name('results');
});

Route::middleware(\App\Http\Middleware\StudentAuth::class)->prefix('student')->name('student.')->group(function () {
    Route::get('/', [StudentController::class, 'dashboard'])->name('dashboard');
    Route::post('/password', [StudentController::class, 'changePassword'])->name('password');
    Route::post('/exams/{exam}/start', [StudentController::class, 'start'])->name('start');
    Route::get('/attempt/{attempt}', [StudentController::class, 'show'])->name('attempt');
    Route::post('/attempt/{attempt}/autosave', [StudentController::class, 'autosave'])->name('autosave');
    Route::post('/attempt/{attempt}/offline-sync', [StudentController::class, 'offlineSync'])->name('offline-sync');
    Route::post('/attempt/{attempt}/objective', [StudentController::class, 'submitObjective'])->name('objective.submit');
    Route::get('/attempt/{attempt}/theory', [StudentController::class, 'theory'])->name('theory');
    Route::post('/attempt/{attempt}/finish', [StudentController::class, 'finish'])->name('finish');
});

// ---- Teacher area: mark sheets, and class-teacher broadsheet / report cards ----
Route::middleware(\App\Http\Middleware\TeacherAuth::class)->prefix('teacher')->name('teacher.')->group(function () {
    Route::get('/', [TeacherController::class, 'dashboard'])->name('dashboard');
    Route::post('/password', [TeacherController::class, 'changePassword'])->name('password');
    Route::get('/sheet/{schoolClass}/{subject}', [TeacherController::class, 'sheet'])->name('sheet');
    Route::get('/sheet/{schoolClass}/{subject}/template', [TeacherController::class, 'marksTemplate'])->name('sheet.template');
    Route::get('/sheet/{schoolClass}/{subject}/import', [TeacherController::class, 'marksImportForm'])->name('sheet.import');
    Route::post('/sheet/{schoolClass}/{subject}/import/preview', [TeacherController::class, 'marksImportPreview'])->name('sheet.import.preview');
    Route::post('/sheet/{schoolClass}/{subject}/import/confirm', [TeacherController::class, 'marksImportConfirm'])->name('sheet.import.confirm');
    Route::post('/sheet/{schoolClass}/{subject}', [TeacherController::class, 'saveSheet'])->name('sheet.save');
    Route::post('/sheet/{schoolClass}/{subject}/cbt', [TeacherController::class, 'importCbt'])->name('sheet.cbt');
    Route::post('/sheet/{schoolClass}/{subject}/cbt/{exam}/theory', [TeacherController::class, 'saveCbtTheory'])->name('sheet.cbt.theory');
    Route::get('/broadsheet', [ReportController::class, 'broadsheet'])->name('broadsheet');
    Route::get('/cards', [ReportController::class, 'cards'])->name('cards');
    Route::get('/card/{student}', [ReportController::class, 'card'])->name('card');
    Route::get('/remarks', [ReportController::class, 'remarks'])->name('remarks');
    Route::post('/remarks', [ReportController::class, 'saveRemarks'])->name('remarks.save');
    Route::get('/ratings/{student}', [ReportController::class, 'ratings'])->name('ratings');
    Route::post('/ratings/{student}', [ReportController::class, 'saveRatings'])->name('ratings.save');
    Route::post('/ratings-default', [ReportController::class, 'defaultRatings'])->name('ratings.default');
    // Class teacher: register students of own class
    Route::get('/class/{schoolClass}/students', [TeacherController::class, 'students'])->name('students');
    Route::post('/class/{schoolClass}/students', [TeacherController::class, 'addStudent'])->name('students.add');
    Route::post('/student/{student}/reset', [TeacherController::class, 'resetStudentPassword'])->name('students.reset');
});
