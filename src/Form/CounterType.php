<?php

namespace App\Form;

use App\Entity\Counter;
use App\Entity\Product;
use App\Entity\User;
use App\Entity\Warehouse;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CounterType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('quantity', null, [
                'label' => 'تعداد',
                'attr' => [
                    'min' => 1,
                    'class' => 'w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white',
                ],
            ])
            ->add('product', EntityType::class, [
                'class' => Product::class,
                'label' => 'محصول',
                'choice_label' => function (Product $product) {
                    return $product->getName() . ' (#' . $product->getId() . ')';
                },
                'attr' => [
                    'class' => 'w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white',
                ],
            ])
            ->add('warehouse', EntityType::class, [
                'class' => Warehouse::class,
                'label' => 'انبار',
                'choice_label' => function (Warehouse $warehouse) {
                    return $warehouse->getName() . ' (' . $warehouse->getCode() . ')';
                },
                'attr' => [
                    'class' => 'w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white',
                ],
            ])
            ->add('user', EntityType::class, [
                'class' => User::class,
                'label' => 'کاربر',
                'choice_label' => function (User $user) {
                    $displayName = trim(($user->getFirstName() ?? '') . ' ' . ($user->getLastName() ?? ''));
                    return $displayName !== '' ? $displayName : $user->getUserIdentifier();
                },
                'attr' => [
                    'class' => 'w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white',
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Counter::class,
        ]);
    }
}
