<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Form;
use App\Models\FormField;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;

class FormListController extends Controller
{
    use AuthorizesRequests;
    // Get forms list from database
    public function getFormList(Request $request){
        $forms = Form::with('formFields')
            ->where('organization_id', $request->user()->organization_id)
            ->get();
        return response()->json($forms);
    }


    // Delete form and its related fields from database
    public function deleteForm( Form $form){
        $this->authorize('delete', $form);

        DB::transaction(function () use ($form) {
        $form->formFields()->delete();
        $form->delete();
        });

        return response()->json(['message' => 'Form deleted']);
    }

    
}