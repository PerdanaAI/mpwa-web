<?php
/*
Copyright © Magd Almuntaser, OneXGen Technology. All rights reserved.
Project: MPWA Whatsapp Gateway | Multi Device
Licensed under the CC BY-NC-ND 4.0 License.
For details, visit https://creativecommons.org/licenses/by-nc-nd/4.0/.
*/

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Exports\ContactsExport;
use App\Imports\ContactImport;
use App\Models\Contact;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ContactController extends Controller
{



    public function getContactByTagId($id, Request $request)
    {
        $term = trim((string) $request->search);
        $contacts = Contact::whereTagId($id)->whereUserId($request->user()->id)->when($term !== '', function ($query) use ($term) {
            $query->where(function ($inner) use ($term) {
                $inner->where('name', 'like', '%' . $term . '%')
                    ->orWhere('number', 'like', '%' . $term . '%');
            });
        })->latest()->paginate(15);
        $start_page = $contacts->currentPage();
        $last_page = $contacts->lastPage();
        $html = view('theme::pages.phonebook.datacontact', compact('contacts'))->render();
        return response()->json(['html' => $html, 'last_page' => $last_page, 'start_page' => $start_page, 'total' => $contacts->total()]);
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'number' => ['required', 'min:8', 'max:13'],
                'name' => ['nullable', 'string', 'max:191'],
                'tag_id' => ['required', 'integer'],
            ]);
            $request->user()->phonebooks()->findOrFail($request->tag_id);
            $chck = $request->user()->contacts()->where('number', $request->number)->whereTagId($request->tag_id)->first();
            if ($chck) return response()->json(['error' => true, 'msg' => __('Number already exists in this phonebook!')]);

            $request->user()->contacts()->create($request->only(['name', 'number', 'tag_id']));
            return response()->json(['error' => false, 'msg' => __('Success add contact!')]);
        } catch (\Throwable $th) {
            return response()->json(['error' => true, 'msg' => __('Something errors!')]);
        }
    }

    public function destroy(Request $request, Contact $contact)
    {
        abort_unless($contact->user_id === $request->user()->id, 404);
        $contact->delete();
        return response()->json(['error' => false, 'msg' => __('Success delete contact!')]);
    }

    public function destroyAll(Request $request, $id)
    {
        try {
            $request->user()->contacts()->whereTagId($id)->delete();
            return response()->json(['error' => false, 'msg' => __('Success delete all contact!')]);
        } catch (\Throwable $th) {
            return response()->json(['error' => true, 'msg' => __('Something errors!')]);
        }
    }


    public function import(Request $request)
    {
        try {
            $request->validate(['fileContacts' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:10240']]);
            $phonebook = $request->user()->phonebooks()->findOrFail($request->phonebook_id);
            Excel::import(new ContactImport($phonebook->id), $request->file('fileContacts')->store('temp'));
            return response()->json(['error' => false, 'msg' => __('Success import contact!')]);
        } catch (\Throwable $th) {
            return response()->json(['error' => true, 'msg' => $th->getMessage()]);
        }
    }
    public function export(Request $request, $id)
    {

        try {
            //code...
            $tag = $request->user()->phonebooks()->findOrFail($id);
            $name = preg_replace('/[^\p{L}\p{N}_\- ]/u', '_', $tag->name) . '.xlsx';
            // Clean the output buffer
            if (ob_get_length()) {
                ob_end_clean();
            }
            return Excel::download(new ContactsExport($tag->id, $request->user()->id), $name);
        } catch (\Throwable $th) {
            return __('something errors');
        }
    }
}
