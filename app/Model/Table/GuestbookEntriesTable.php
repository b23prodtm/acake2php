<?php
namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class GuestbookEntriesTable extends Table
{
    public function initialize(array $config)
    {
        parent::initialize($config);
        $this->addBehavior('Timestamp', [
            'events' => ['Model.beforeSave' => ['created' => 'new']],
        ]);
    }

    public function validationDefault(Validator $validator)
    {
        $validator
            ->scalar('author')->minLength('author', 2)->maxLength('author', 80)
            ->requirePresence('author', 'create')->notEmptyString('author')
            ->scalar('message')->minLength('message', 2)->maxLength('message', 500)
            ->requirePresence('message', 'create')->notEmptyString('message')
            ->scalar('status')->inList('status', ['visible', 'hidden'])
            ->notEmptyString('status');

        return $validator;
    }
}
