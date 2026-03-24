<?php

namespace App\Form;

use App\Entity\Bokit;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Range;

class AddBokit extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label'       => 'Nom du bokit',
                'constraints' => [
                    new NotBlank(['message' => 'Le nom est obligatoire.']),
                    new Length(['max' => 255]),
                ],
            ])
            ->add('image', TextType::class, [
                'label'       => 'URL de l\'image',
                'constraints' => [
                    new NotBlank(['message' => 'L\'URL de l\'image est obligatoire.']),
                    new Length(['max' => 255]),
                ],
            ])
            ->add('rating', NumberType::class, [
                'label'   => 'Note (0 à 5)',
                'scale'   => 1,
                'constraints' => [
                    new NotBlank(['message' => 'La note est obligatoire.']),
                    new Range(['min' => 0, 'max' => 5]),
                ],
            ])
            ->add('description', TextareaType::class, [
                'label'       => 'Description',
                'constraints' => [
                    new NotBlank(['message' => 'La description est obligatoire.']),
                ],
            ])
            ->add('price', TextType::class, [
                'label'       => 'Prix (ex : 4.50 €)',
                'constraints' => [
                    new NotBlank(['message' => 'Le prix est obligatoire.']),
                    new Length(['max' => 20]),
                ],
            ])
            ->add('delivery', TextType::class, [
                'label'       => 'Frais de livraison (ex : Frais de livraison : 0.99 €)',
                'constraints' => [
                    new NotBlank(['message' => 'Les frais de livraison sont obligatoires.']),
                    new Length(['max' => 100]),
                ],
            ])
            ->add('time', TextType::class, [
                'label'       => 'Délai (ex : 15-25 min)',
                'constraints' => [
                    new NotBlank(['message' => 'Le délai est obligatoire.']),
                    new Length(['max' => 100]),
                ],
            ])
            ->add('category', ChoiceType::class, [
                'label'   => 'Catégorie',
                'choices' => [
                    'Précomposé'      => 'precompose',
                    'Custom complet'  => 'custom_complet',
                    'Custom'          => 'custom',
                ],
                'constraints' => [
                    new NotBlank(['message' => 'La catégorie est obligatoire.']),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Bokit::class,
        ]);
    }
}
