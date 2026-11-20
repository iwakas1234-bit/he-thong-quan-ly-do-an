<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Major;
use App\Models\ProjectPeriod;
use App\Models\ResearchField;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        $periods = ProjectPeriod::latest()->get();
        $departments = Department::withCount(['majors', 'users'])->get();
        $majors = Major::with('department')->get();
        $researchFields = ResearchField::with('department')->get();

        return view('admin.categories.index', compact('periods', 'departments', 'majors', 'researchFields'));
    }

    // ==================== 1. ĐỢT ĐỒ ÁN / THỰC TẬP ====================
    public function storePeriod(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:course_project,graduation_project,internship',
            'academic_year' => 'required|string|max:20',
            'semester' => 'required|integer|min:1|max:3',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'registration_deadline' => 'required|date',
            'submission_deadline' => 'required|date|after_or_equal:registration_deadline',
            'status' => 'required|in:upcoming,active,closed',
        ]);

        ProjectPeriod::create($data);

        return back()->with('success', 'Đã thêm đợt đồ án / thực tập mới!')->with('active_tab', 'periods');
    }

    public function updatePeriod(Request $request, ProjectPeriod $period)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:course_project,graduation_project,internship',
            'academic_year' => 'required|string|max:20',
            'semester' => 'required|integer|min:1|max:3',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'registration_deadline' => 'required|date',
            'submission_deadline' => 'required|date|after_or_equal:registration_deadline',
            'status' => 'required|in:upcoming,active,closed',
        ]);

        $period->update($data);

        return back()->with('success', 'Đã cập nhật đợt đồ án / thực tập!')->with('active_tab', 'periods');
    }

    public function destroyPeriod(ProjectPeriod $period)
    {
        $period->delete();
        return back()->with('success', 'Đã xóa đợt đồ án!')->with('active_tab', 'periods');
    }

    // ==================== 2. BỘ MÔN ====================
    public function storeDepartment(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:20|unique:departments,code',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ], [
            'code.unique' => 'Mã bộ môn này đã tồn tại.',
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        Department::create($data);

        return back()->with('success', 'Đã thêm bộ môn mới!')->with('active_tab', 'departments');
    }

    public function updateDepartment(Request $request, Department $department)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('departments', 'code')->ignore($department->id)],
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        $department->update($data);

        return back()->with('success', 'Đã cập nhật bộ môn!')->with('active_tab', 'departments');
    }

    public function destroyDepartment(Department $department)
    {
        if ($department->users()->exists() || $department->majors()->exists()) {
            return back()
                ->with('error', 'Không thể xóa bộ môn đang có chuyên ngành hoặc giảng viên/sinh viên trực thuộc!')
                ->with('active_tab', 'departments');
        }

        $department->delete();
        return back()->with('success', 'Đã xóa bộ môn!')->with('active_tab', 'departments');
    }

    // ==================== 3. CHUYÊN NGÀNH ====================
    public function storeMajor(Request $request)
    {
        $data = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'code' => 'required|string|max:20|unique:majors,code',
            'name' => 'required|string|max:255',
        ], [
            'code.unique' => 'Mã chuyên ngành này đã tồn tại.',
        ]);

        Major::create($data);

        return back()->with('success', 'Đã thêm chuyên ngành mới!')->with('active_tab', 'majors');
    }

    public function updateMajor(Request $request, Major $major)
    {
        $data = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'code' => ['required', 'string', 'max:20', Rule::unique('majors', 'code')->ignore($major->id)],
            'name' => 'required|string|max:255',
        ]);

        $major->update($data);

        return back()->with('success', 'Đã cập nhật chuyên ngành!')->with('active_tab', 'majors');
    }

    public function destroyMajor(Major $major)
    {
        $major->delete();
        return back()->with('success', 'Đã xóa chuyên ngành!')->with('active_tab', 'majors');
    }

    // ==================== 4. LĨNH VỰC NGHIÊN CỨU ====================
    public function storeField(Request $request)
    {
        $data = $request->validate([
            'department_id' => 'nullable|exists:departments,id',
            'name' => 'required|string|max:255',
        ]);

        ResearchField::create($data);

        return back()->with('success', 'Đã thêm lĩnh vực nghiên cứu!')->with('active_tab', 'fields');
    }

    public function updateField(Request $request, ResearchField $field)
    {
        $data = $request->validate([
            'department_id' => 'nullable|exists:departments,id',
            'name' => 'required|string|max:255',
        ]);

        $field->update($data);

        return back()->with('success', 'Đã cập nhật lĩnh vực nghiên cứu!')->with('active_tab', 'fields');
    }

    public function destroyField(ResearchField $field)
    {
        $field->delete();
        return back()->with('success', 'Đã xóa lĩnh vực nghiên cứu!')->with('active_tab', 'fields');
    }
}