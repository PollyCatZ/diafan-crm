<?php namespace Wms\Crm\Components;

use Cms\Classes\ComponentBase;
use Wms\Crm\Models\Document;
use Wms\Crm\Models\Partner;

class Documents extends ComponentBase
{
    public function componentDetails()
    {
        return [
            'name' => 'Documents Component',
            'description' => 'No description provided yet...'
        ];
    }

    public function defineProperties()
    {
        return [];
    }

    public function onRun()
    {
        $user = \Auth::getUser();
        $docs = Document::with('partner')->where('user_id', $user->id)->orderBy('id', 'desc')->paginate(15);
        $this->page['listDocs'] = $docs;
    }
}
