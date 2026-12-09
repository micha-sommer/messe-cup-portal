<?php

namespace App\Form;

use App\Entity\Registration;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CountryType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class RegistrationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class)
            ->add('plainPassword', PasswordType::class, [
                // instead of being set onto the object directly,
                // this is read and encoded in the controller
                'mapped' => false,
                'attr' => ['autocomplete' => 'new-password'],
                'constraints' => [
                    new NotBlank([
                        'message' => 'Please enter a password',
                    ]),
                    new Length([
                        'min' => 6,
                        'minMessage' => 'Your password should be at least {{ limit }} characters',
                        // max length allowed by Symfony for security reasons
                        'max' => 4096,
                    ]),
                ],
            ])
            ->add('club', TextType::class)
            ->add('country', CountryType::class, [
                'preferred_choices' => array('DE', 'NL', 'CH', 'SE', 'AT', 'BE', 'PL', 'CZ', 'DK', 'HU', 'FR', 'IT'),
            ])
            ->add('state', ChoiceType::class, [
                'choices' => [
                    'Baden-Württemberg' => 'BW',
                    'Bayern' => 'BY',
                    'Berlin' => 'BE',
                    'Brandenburg' => 'BB',
                    'Bremen' => 'BR',
                    'Hamburg' => 'HH',
                    'Hessen' => 'HE',
                    'Mecklenburg-Vorpommern' => 'MV',
                    'Niedersachsen' => 'NS',
                    'Nordrhein-Westfalen' => 'NW',
                    'Rheinland-Pfalz' => 'RP',
                    'Saarland' => 'SL',
                    'Sachsen' => 'SN',
                    'Sachsen-Anhalt' => 'SA',
                    'Schleswig-Holstein' => 'SH',
                    'Thüringen' => 'TH',
                ]
            ])
            ->add('firstName', TextType::class)
            ->add('lastName', TextType::class)
            ->add('telephone', TelType::class, ['required' => false])
            ->add('invoiceAddress', TextareaType::class, [
                'required' => false,
                'attr' => ['rows' => 4],
            ])
//            ->add('agreeTerms', CheckboxType::class, [
//                'mapped' => false,
//                'constraints' => [
//                    new IsTrue([
//                        'message' => 'You should agree to our terms.',
//                    ]),
//                ],
//            ])
        ;
    }


    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Registration::class,
        ]);
    }
}
