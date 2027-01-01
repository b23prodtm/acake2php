<?php
namespace App\Model\Table;

use ArrayObject;
use Cake\Event\Event;
use Cake\Datasource\EntityInterface;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Utility\Text;
use Cake\Validation\Validator;

class PostsTable extends Table
{
    public function initialize(array $config)
    {
        parent::initialize($config);
        $this->addBehavior('Timestamp');
    }

    public function afterMarshal(Event $event, EntityInterface $entity, ArrayObject $data, ArrayObject $options)
    {
        if ($entity->isNew() && !$entity->get('slug') && $entity->get('title')) {
            $base = strtolower(Text::slug($entity->get('title'), '-'));
            $base = substr($base ?: 'post', 0, 220);
            $slug = $base;
            $suffix = 2;
            while ($this->exists(['slug' => $slug])) {
                $ending = '-' . $suffix++;
                $slug = substr($base, 0, 220 - strlen($ending)) . $ending;
            }
            $entity->set('slug', $slug);
        }
    }

    public function validationDefault(Validator $validator)
    {
        $validator
            ->scalar('title')->maxLength('title', 200)
            ->requirePresence('title', 'create')->notEmptyString('title')
            ->scalar('slug')->maxLength('slug', 220)->notEmptyString('slug')
            ->scalar('body')->requirePresence('body', 'create')->notEmptyString('body')
            ->scalar('status')->inList('status', ['draft', 'published'])
            ->notEmptyString('status')
            ->dateTime('published_at')->allowEmptyDateTime('published_at');

        return $validator;
    }

    public function buildRules(RulesChecker $rules)
    {
        $rules->add($rules->isUnique(['slug']));

        return $rules;
    }
}
