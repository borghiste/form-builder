<?php


namespace App\Http\Controllers;
 use App\Models\Form;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
class FormController extends Controller
{
    use AuthorizesRequests;
    // get form
    public function getForm( string $id){

        $form = Form::findOrFail($id);
        $this->authorize('view', $form);
        return response()->json($form->load('formFields'));

    }


    // create a new form
    public function createNewForm( Request $request){
        $this->authorize('create', Form::class);

        //  creating a new form

        $validate = $request->validate([
            'name'=> 'required|string|max:255',
            'description'=>'nullable|string',
            'form_fields'=> 'required|array|min:1', 
            'form_fields.*.label' => 'required|string|max:255',
            'form_fields.*.type' => 'required|string|max:255',
            'form_fields.*.required' => 'boolean',
            'form_fields.*.options' => '|array|required_if:form_fields.*.type,select',]);

            $user = auth()->user();

            $newForm = Form::create([
                'name' => $validate['name'],
                'description' => $validate['description'] ?? null,
                'organization_id' => $user?->organization_id,
                'created_by' => $user?->id,
            ]);

            foreach ($validate['form_fields'] as $index => $field) {
                $newForm->formFields()->create([
                    'label' => $field['label'],
                    'type' => $field['type'],
                    'required' => $field['required'] ?? false,
                    'options' => $field['options'] ?? null,
                    'order' => $index,
                ]);
            }

            return response()->json([
                'message' => 'form created successfully',
                'form' => $newForm->load('formFields'),
            ]);

    }

    // UPDATE FORM
    public function updateForm(Request $request, Form $form)
    {
        $this->authorize('update', $form);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'form_fields' => 'sometimes|required|array|min:1',
            'form_fields.*.label' => 'required_with:form_fields|string|max:255',
            'form_fields.*.type' => 'required_with:form_fields|string|max:255',
            'form_fields.*.required' => 'sometimes|boolean',
            'form_fields.*.options' => '|array|required_if:form_fields.*.type,select',
        ]);

        $updatedForm = DB::transaction(function () use ($form, $validated) {
            $form->update([
                'name' => $validated['name'],
                'description' => array_key_exists('description', $validated)
                    ? $validated['description']
                    : $form->description,
            ]);

            if (array_key_exists('form_fields', $validated)) {
                $form->formFields()->delete();

                foreach ($validated['form_fields'] as $index => $field) {
                    $form->formFields()->create([
                        'label' => $field['label'],
                        'type' => $field['type'],
                        'required' => $field['required'] ?? false,
                        'options' => $field['options'] ?? null,
                        'order' => $index,
                    ]);
                }
            }

            return $form->fresh()->load('formFields');
        });

        return response()->json([
            'message' => 'Form updated successfully',
            'form' => $updatedForm,
        ]);
    }
}

