<?php

namespace DMKClub\Bundle\MemberBundle\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Contracts\Translation\TranslatorInterface;

use DMKClub\Bundle\MemberBundle\Entity\MemberFee;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextType;

class MemberFeeType extends AbstractType
{

	/** @var TranslatorInterface */
	protected $translator;

	/**
	 * @param TranslatorInterface $translator
	 */
	public function __construct(TranslatorInterface $translator)
	{
		$this->translator = $translator;
	}

	/**
	 * @param FormBuilderInterface $builder
	 * @param array                $options
	 */
	public function buildForm(FormBuilderInterface $builder, array $options)
	{
		$this->buildPlainFields($builder, $options);
		$this->buildRelationFields($builder, $options);
	}
	/**
	 * @param FormBuilderInterface $builder
	 * @param array $options
	 */
	protected function buildPlainFields(FormBuilderInterface $builder, array $options)
	{

	    $builder->add('payedTotal', MoneyType::class, [
	        'required' => false,
	        'divisor' => 100,
	        'label' => 'dmkclub.member.memberfee.payed_total.label'
	    ]);

	    $builder->add('payedFull', CheckboxType::class, [
	        'required' => false,
	        'mapped' => false,
	        'label' => 'dmkclub.member.memberfee.payed_full.label'
	    ]);

	    $entity = $options['data'] ?? null;
	    if ($entity instanceof MemberFee && null !== $entity->getId()) {
	        $builder->add('writtenOffTotal', MoneyType::class, [
	            'required' => false,
	            'divisor' => 100,
	            'label' => 'dmkclub.member.memberfee.written_off_total.label'
	        ]);

	        $builder->add('writtenOffAt', DateType::class, [
	            'required' => false,
	            'widget' => 'single_text',
	            'label' => 'dmkclub.member.memberfee.written_off_at.label'
	        ]);

	        $builder->add('writtenOffReason', TextType::class, [
	            'required' => false,
	            'label' => 'dmkclub.member.memberfee.written_off_reason.label'
	        ]);
	    }

	    $builder->add('directDebitMandateId', TextType::class, [
	        'required' => false,
	        'label' => 'dmkclub.member.memberfee.direct_debit_mandate_id.label'
	    ]);

	    $builder->add('remittance_information', TextType::class, [
	        'required' => false,
	        'label' => 'dmkclub.member.memberfee.remittance_information.label'
	    ]);
	}

    /**
     * @param FormBuilderInterface $builder
     * @param array $options
     * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
     */
    public function buildRelationFields(FormBuilderInterface $builder, array $options)
    {
    }

    /**
     * @param OptionsResolver $resolver
     */
    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(
            array(
                'data_class' => MemberFee::class,
                'cascade_validation' => true,
            )
        );
    }
}
