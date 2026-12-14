<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Services\Period;
class FilterRequest extends FormRequest {
public function rules():array{return ['category_id'=>'nullable|integer','status'=>'nullable|in:draft,published,closed','search'=>'nullable|string|max:255','sort'=>'nullable|in:new,old,most,least','from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d','link_id'=>'nullable|integer','suspicious'=>'nullable|boolean','user_id'=>'nullable|integer','entity'=>'nullable|string|max:48'];}
}
