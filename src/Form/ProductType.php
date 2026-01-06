<?php

namespace App\Form;

use App\Entity\Product;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;

class ProductType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Product Name',
                'attr' => [
                    'class' => 'border rounded px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-blue-500'
                ],
                'row_attr' => ['class' => 'mb-4'],
                'label_attr' => ['class' => 'block mb-1 font-semibold']
            ])
            ->add('sepidarId', TextType::class, [
                'label' => 'Sepidar ID',
                'attr' => [
                    'class' => 'border rounded px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-blue-500'
                ],
                'row_attr' => ['class' => 'mb-4'],
                'label_attr' => ['class' => 'block mb-1 font-semibold']
            ])
            ->add('barcode', TextType::class, [
                'label' => 'بارکد',
                'required' => false,
                'attr' => [
                    'class' => 'border rounded px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-blue-500',
                    'placeholder' => 'بارکد (اختیاری)'
                ],
                'row_attr' => ['class' => 'mb-4'],
                'label_attr' => ['class' => 'block mb-1 font-semibold']
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Product::class,
        ]);
    }
}
