<?php

namespace App\Form;

use App\Entity\Mascota;
use App\Entity\Servicio;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;
use Symfony\Component\Validator\Constraints\NotBlank;

final class SolicitudCitaType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('mascota', EntityType::class, [
                'class' => Mascota::class,
                'choices' => $options['mascotas'],
                'choice_label' => static fn (Mascota $mascota): string => $mascota->getNombre().' · '.$mascota->getRaza(),
                'placeholder' => 'Selecciona una mascota',
                'label' => 'Mascota',
                'constraints' => [new NotBlank(message: 'Selecciona una mascota.')],
            ])
            ->add('servicio', EntityType::class, [
                'class' => Servicio::class,
                'choices' => $options['servicios'],
                'choice_label' => static fn (Servicio $servicio): string => $servicio->getNombre(),
                'choice_attr' => static fn (Servicio $servicio): array => [
                    'data-duration-minutes' => (string) ($servicio->getDuracionMins() ?? 0),
                ],
                'placeholder' => 'Selecciona un servicio',
                'data' => $options['servicioSeleccionado'],
                'label' => 'Servicio',
                'constraints' => [new NotBlank(message: 'Selecciona un servicio.')],
            ])
            ->add('inicio', DateTimeType::class, [
                'widget' => 'single_text',
                'input' => 'datetime',
                'label' => 'Fecha y hora preferidas',
                'attr' => ['min' => (new \DateTimeImmutable())->format('Y-m-d\TH:i')],
                'constraints' => [
                    new NotBlank(message: 'Selecciona una fecha y hora.'),
                    new GreaterThanOrEqual('now', message: 'Elige una fecha y hora futuras.'),
                ],
            ])
            ->add('notas', TextareaType::class, [
                'required' => false,
                'label' => 'Comentarios (opcional)',
                'attr' => ['rows' => 4, 'placeholder' => 'Cuéntanos cualquier detalle que debamos tener en cuenta.'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'mascotas' => [],
            'servicios' => [],
            'servicioSeleccionado' => null,
        ]);
        $resolver->setAllowedTypes('mascotas', 'array');
        $resolver->setAllowedTypes('servicios', 'array');
        $resolver->setAllowedTypes('servicioSeleccionado', ['null', Servicio::class]);
    }
}
