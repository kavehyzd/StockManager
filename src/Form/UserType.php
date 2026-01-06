<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class UserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isEdit = $options['is_edit'] ?? false;

        $roleGroups = [
            'ROLE_DASHBOARD_VIEW' => ['group' => 'داشبورد'],
            'ROLE_INVENTORY_VIEW' => ['group' => 'انبارگردانی'],
            'ROLE_INVENTORY_EDIT' => ['group' => 'انبارگردانی'],
            'ROLE_PRODUCT_VIEW' => ['group' => 'محصولات'],
            'ROLE_PRODUCT_MANAGE' => ['group' => 'محصولات'],
            'ROLE_PRODUCT_IMPORT_EXPORT' => ['group' => 'محصولات'],
            'ROLE_WAREHOUSE_VIEW' => ['group' => 'انبارها'],
            'ROLE_WAREHOUSE_MANAGE' => ['group' => 'انبارها'],
            'ROLE_USER_VIEW' => ['group' => 'کاربران'],
            'ROLE_USER_MANAGE' => ['group' => 'کاربران'],
            'ROLE_ADMIN' => ['group' => 'مدیریت سامانه'],
        ];
        
        $builder
            ->add('firstName', TextType::class, [
                'label' => 'نام',
                'required' => true,
                'attr' => [
                    'class' => 'w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:focus:ring-blue-400 focus:border-transparent bg-white dark:bg-gray-700 text-gray-900 dark:text-white',
                    'placeholder' => 'نام را وارد کنید',
                ],
                'constraints' => [
                    new NotBlank(['message' => 'وارد کردن نام الزامی است']),
                ],
            ])
            ->add('lastName', TextType::class, [
                'label' => 'نام خانوادگی',
                'required' => true,
                'attr' => [
                    'class' => 'w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:focus:ring-blue-400 focus:border-transparent bg-white dark:bg-gray-700 text-gray-900 dark:text-white',
                    'placeholder' => 'نام خانوادگی را وارد کنید',
                ],
                'constraints' => [
                    new NotBlank(['message' => 'وارد کردن نام خانوادگی الزامی است']),
                ],
            ])
            ->add('username', TextType::class, [
                'label' => 'نام کاربری',
                'attr' => [
                    'class' => 'w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:focus:ring-blue-400 focus:border-transparent bg-white dark:bg-gray-700 text-gray-900 dark:text-white',
                    'placeholder' => 'نام کاربری را وارد کنید',
                ],
            ])
            ->add('roles', ChoiceType::class, [
                'label' => 'نقش‌ها',
                'choices' => [
                    'داشبورد' => [
                        'نمایش داشبورد' => 'ROLE_DASHBOARD_VIEW',
                    ],
                    'انبارگردانی' => [
                        'مشاهده' => 'ROLE_INVENTORY_VIEW',
                        'ثبت / ویرایش' => 'ROLE_INVENTORY_EDIT',
                    ],
                    'محصولات' => [
                        'مشاهده' => 'ROLE_PRODUCT_VIEW',
                        'ایجاد / ویرایش / حذف' => 'ROLE_PRODUCT_MANAGE',
                        'ورود / خروج اکسل' => 'ROLE_PRODUCT_IMPORT_EXPORT',
                    ],
                    'انبارها' => [
                        'مشاهده' => 'ROLE_WAREHOUSE_VIEW',
                        'ایجاد / ویرایش / حذف' => 'ROLE_WAREHOUSE_MANAGE',
                    ],
                    'کاربران' => [
                        'مشاهده' => 'ROLE_USER_VIEW',
                        'ایجاد / ویرایش / حذف' => 'ROLE_USER_MANAGE',
                    ],
                    'مدیریت سامانه' => [
                        'مدیر ارشد' => 'ROLE_ADMIN',
                    ],
                ],
                'multiple' => true,
                'expanded' => true,
                'choice_attr' => static function ($choice, $key, $value) use ($roleGroups): array {
                    $group = $roleGroups[$value]['group'] ?? 'سایر';
                    return [
                        'data-group' => $group,
                        'class' => 'hidden', // کنترل استایل در Twig به صورت سفارشی
                    ];
                },
            ])
            ->add('password', PasswordType::class, [
                'label' => $isEdit ? 'رمز عبور (خالی بگذارید اگر نمی‌خواهید تغییر کند)' : 'رمز عبور',
                'mapped' => false,
                'required' => !$isEdit,
                'attr' => [
                    'class' => 'w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:focus:ring-blue-400 focus:border-transparent bg-white dark:bg-gray-700 text-gray-900 dark:text-white',
                    'placeholder' => 'رمز عبور را وارد کنید',
                ],
                'constraints' => $isEdit ? [] : [
                    new NotBlank([
                        'message' => 'لطفاً رمز عبور را وارد کنید',
                    ]),
                    new Length([
                        'min' => 6,
                        'minMessage' => 'رمز عبور باید حداقل {{ limit }} کاراکتر باشد',
                        'max' => 4096,
                    ]),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'is_edit' => false,
        ]);
    }
}
