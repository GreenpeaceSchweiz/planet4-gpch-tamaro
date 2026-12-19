<?php
/**
 * Plugin Name:       Planet4 GPCH Tamaro
 * Description:       A plugin to provide the RaiseNow Tamaro Widget as a configurable block.
 * Version:           1.0.29
 * Requires at least: 5.9
 * Requires PHP:      7.0
 * Author:            Greenpeace Switzerland
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       planet4-gpch-tamaro
 *
 * @package           create-block
 */

use Timber\Timber;

include('includes/settings.php');

function create_block_planet4_gpch_tamaro_block_init() {
	register_block_type( __DIR__ . '/build', array( 'render_callback' => 'planet4_gpch_tamaro_render_callback' ) );
}

add_action( 'init', 'create_block_planet4_gpch_tamaro_block_init' );

function planet4_gpch_tamaro_render_callback( $block_attributes, $content ) {
	$defaultAttributes = array();
	$tamaroAttributes = array();

	// Default Attributes

	$defaultAttributes['debug'] = 'false';
	$defaultAttributes['testMode'] = 'false';
	$defaultAttributes['language'] = 'en';
	$defaultAttributes['donationTypes'] = 'both';
	$defaultAttributes['defaultPaymentType'] = 'onetime';
	$defaultAttributes['defaultRecurringInterval'] = 'monthly';
	$defaultAttributes['paymentMethodsOnetime'] = array( 'twint', 'card', 'apple_pay', 'google_pay', 'ch_qr_reference', 'paypal' );
	$defaultAttributes['paymentMethodsRecurring'] = array( 'twint', 'card', 'apple_pay', 'google_pay', 'direct_debit' );
	$defaultAttributes['minimumCustomAmountOnetime'] = 1;
	$defaultAttributes['amountsOnetime'] = '39,84,150,250';
	$defaultAttributes['minimumCustomAmountRecurringMonthly'] = 2;
	$defaultAttributes['minimumCustomAmountRecurringQuarterly'] = 6;
	$defaultAttributes['minimumCustomAmountRecurringSemestral'] = 12;
	$defaultAttributes['minimumCustomAmountRecurringYearly'] = 24;
	$defaultAttributes['amountsRecurringMonthly'] = '7,10,20,50';
	$defaultAttributes['preselectCoverTransactionFees'] = false;
	$defaultAttributes['salesforceCampaignID'] = get_option('default_salesforce_campaign_id');
	$defaultAttributes['salesforceProduct'] = 'Standard Donation';

	// Tamaro Attributes

	// debug
	if ( array_key_exists('debug', $block_attributes) && $block_attributes['debug'] === true ) {
		$tamaroAttributes['debug'] = 'true';
	} else {
		$tamaroAttributes['debug'] = $defaultAttributes['debug'];
	}

	// testMode
	if ( array_key_exists('testMode', $block_attributes) && $block_attributes['testMode'] === true ) {
		$tamaroAttributes['testMode'] = 'true';
	} else {
		$tamaroAttributes['testMode'] = $defaultAttributes['testMode'];
	}

	// language
	$allowedLanguages = array( 'de', 'fr', 'it' );
	if ( array_key_exists( 'language', $block_attributes ) && in_array( $block_attributes['language'], $allowedLanguages ) ) {
		$tamaroAttributes['language'] = $block_attributes['language'];
	} else {
		$tamaroAttributes['language'] = $defaultAttributes['language'];
	}

	// donationTypes
	$allowedDonationTypes = array( 'both', 'recurring', 'onetime' );
	if ( array_key_exists( 'donationTypes', $block_attributes ) && in_array( $block_attributes['donationTypes'], $allowedDonationTypes ) ) {
		$tamaroAttributes['donationTypes'] = $block_attributes['donationTypes'];
	} else {
		$tamaroAttributes['donationTypes'] = $defaultAttributes['donationTypes'];
	}

	// defaultPaymentType
	$allowedDefaultPaymentTypes = array( 'onetime', 'recurring' );
	if ( array_key_exists( 'defaultPaymentType', $block_attributes ) && in_array( $block_attributes['defaultPaymentType'], $allowedDefaultPaymentTypes ) ) {
		$tamaroAttributes['defaultPaymentType'] = $block_attributes['defaultPaymentType'];
	} else {
		$tamaroAttributes['defaultPaymentType'] = $defaultAttributes['defaultPaymentType'];
	}

	// defaultRecurringInterval
	$allowedDefaultRecurringIntervals = array( 'monthly', 'quarterly', 'semestral', 'yearly' );
	if ( array_key_exists( 'defaultRecurringInterval', $block_attributes ) && in_array( $block_attributes['defaultRecurringInterval'], $allowedDefaultRecurringIntervals ) ) {
		$tamaroAttributes['defaultRecurringInterval'] = $block_attributes['defaultRecurringInterval'];
	} else {
		$tamaroAttributes['defaultRecurringInterval'] = $defaultAttributes['defaultRecurringInterval'];
	}

	// paymentMethodsOnetime and paymentMethodsRecurring
	foreach ( array( 'paymentMethodsOnetime', 'paymentMethodsRecurring' ) as $key ) {
		$allowedMethods = $defaultAttributes[ $key ];
		if ( ! array_key_exists( $key, $block_attributes ) ) {
			$tamaroAttributes[ $key ] = $allowedMethods;
			continue;
		}

		$methods = $block_attributes[ $key ];
		$valid = is_array( $methods ) && count( $methods ) > 0;

		if ( $valid ) {
			foreach ( $methods as $method ) {
				if ( ! is_string( $method ) || ! in_array( $method, $allowedMethods, true ) ) {
					$valid = false;
					break;
				}
			}
		}

		if ( $valid ) {
			$tamaroAttributes[ $key ] = array_values( array_unique( $methods ) );
		} else {
			error_log( 'Invalid Tamaro ' . $key . '; using default payment methods.' );
			$tamaroAttributes[ $key ] = $allowedMethods;
		}
	}

	if ( array_key_exists( 'preselectedAmountOnetime', $block_attributes ) && is_integer( $block_attributes['preselectedAmountOnetime'] ) && $block_attributes['preselectedAmountOnetime'] > 0 ) {
		$tamaroAttributes['preselectedAmountOnetime'] = $block_attributes['preselectedAmountOnetime'];
	}

	if ( array_key_exists( 'preselectedAmountRecurringMonthly', $block_attributes ) && is_integer( $block_attributes['preselectedAmountRecurringMonthly'] ) && $block_attributes['preselectedAmountRecurringMonthly'] > 0 ) {
		$recurringIntervalMultipliers = array(
			'monthly' => 1,
			'quarterly' => 3,
			'semestral' => 6,
			'yearly' => 12,
		);
		foreach ( $recurringIntervalMultipliers as $interval => $multiplier ) {
			$tamaroAttributes['preselectedAmountRecurring' . ucfirst( $interval )] = $block_attributes['preselectedAmountRecurringMonthly'] * $multiplier;
		}
	}

	if ( $tamaroAttributes['defaultPaymentType'] === 'onetime' && isset( $tamaroAttributes['preselectedAmountOnetime'] ) ) {
		$tamaroAttributes['preselectedAmount'] = $tamaroAttributes['preselectedAmountOnetime'];
	} elseif ( $tamaroAttributes['defaultPaymentType'] === 'recurring' ) {
		$defaultRecurringAmountKey = 'preselectedAmountRecurring' . ucfirst( $tamaroAttributes['defaultRecurringInterval'] );
		if ( isset( $tamaroAttributes[ $defaultRecurringAmountKey ] ) ) {
			$tamaroAttributes['preselectedAmount'] = $tamaroAttributes[ $defaultRecurringAmountKey ];
		}
	}

	// minimumCustomAmountOnetime
	if ( array_key_exists( 'minimumCustomAmountOnetime', $block_attributes ) && is_integer( $block_attributes['minimumCustomAmountOnetime'] ) ) {
		$tamaroAttributes['minimumCustomAmountOnetime'] = $block_attributes['minimumCustomAmountOnetime'];
	} else {
		$tamaroAttributes['minimumCustomAmountOnetime'] = $defaultAttributes['minimumCustomAmountOnetime'];
	}

	// amountsOnetime
	if ( array_key_exists( 'amountsOnetime', $block_attributes ) && is_string( $block_attributes['amountsOnetime'] ) && ( ! empty( $block_attributes['amountsOnetime'] ) ) ) {
		$tamaroAttributes['amountsOnetime'] = $block_attributes['amountsOnetime'];
	} else {
		$tamaroAttributes['amountsOnetime'] = $defaultAttributes['amountsOnetime'];
	}

	// minimumCustomAmountRecurringMonthly
	if ( array_key_exists( 'minimumCustomAmountRecurringMonthly', $block_attributes ) && is_integer( $block_attributes['minimumCustomAmountRecurringMonthly'] ) ) {
		$minimumCustomAmountRecurringMonthly                       = $block_attributes['minimumCustomAmountRecurringMonthly'];
		$tamaroAttributes['minimumCustomAmountRecurringMonthly']   = $minimumCustomAmountRecurringMonthly;
		$tamaroAttributes['minimumCustomAmountRecurringQuarterly'] = $minimumCustomAmountRecurringMonthly * 3;
		$tamaroAttributes['minimumCustomAmountRecurringSemestral'] = $minimumCustomAmountRecurringMonthly * 6;
		$tamaroAttributes['minimumCustomAmountRecurringYearly']    = $minimumCustomAmountRecurringMonthly * 12;
	} else {
		$tamaroAttributes['minimumCustomAmountRecurringMonthly']   = $defaultAttributes['minimumCustomAmountRecurringMonthly'];
		$tamaroAttributes['minimumCustomAmountRecurringQuarterly'] = $defaultAttributes['minimumCustomAmountRecurringQuarterly'];
		$tamaroAttributes['minimumCustomAmountRecurringSemestral'] = $defaultAttributes['minimumCustomAmountRecurringSemestral'];
		$tamaroAttributes['minimumCustomAmountRecurringYearly']    = $defaultAttributes['minimumCustomAmountRecurringYearly'];
	}

	// amountsRecurringMonthly
	if ( array_key_exists( 'amountsRecurringMonthly', $block_attributes ) && is_string( $block_attributes['amountsRecurringMonthly'] ) && ( ! empty( $block_attributes['amountsRecurringMonthly'] ) ) ) {
		$amountsRecurringMonthly                       = $block_attributes['amountsRecurringMonthly'];
		$tamaroAttributes['amountsRecurringMonthly']   = $amountsRecurringMonthly;
		$tamaroAttributes['amountsRecurringQuarterly'] = multiplyAmounts( $amountsRecurringMonthly, 3 );
		$tamaroAttributes['amountsRecurringSemestral'] = multiplyAmounts( $amountsRecurringMonthly, 6 );
		$tamaroAttributes['amountsRecurringYearly']    = multiplyAmounts( $amountsRecurringMonthly, 12 );
	} else {
		$defaultAmountsRecurringMonthly                = $defaultAttributes['amountsRecurringMonthly'];
		$tamaroAttributes['amountsRecurringMonthly']   = $defaultAmountsRecurringMonthly;
		$tamaroAttributes['amountsRecurringQuarterly'] = multiplyAmounts( $defaultAmountsRecurringMonthly, 3 );
		$tamaroAttributes['amountsRecurringSemestral'] = multiplyAmounts( $defaultAmountsRecurringMonthly, 6 );
		$tamaroAttributes['amountsRecurringYearly']    = multiplyAmounts( $defaultAmountsRecurringMonthly, 12 );
	}

	// preselectCoverTransactionFees
	$tamaroAttributes['preselectCoverTransactionFees'] = $block_attributes['preselectCoverTransactionFees'] ?? $defaultAttributes['preselectCoverTransactionFees'];

	// Amount descriptions
	if ( ! empty( $block_attributes['useAmountDescriptions'] ) ) {
		$tamaroAttributes['amountDescriptionsOnetime'] = is_array( $block_attributes['amountDescriptionsOnetime'] ?? null )
			? $block_attributes['amountDescriptionsOnetime']
			: array();

		$tamaroAttributes['amountDescriptionCustomOnetime'] = is_string( $block_attributes['amountDescriptionCustomOnetime'] ?? null )
			? $block_attributes['amountDescriptionCustomOnetime']
			: '';

		$tamaroAttributes['amountDescriptionsRecurringMonthly'] = is_array( $block_attributes['amountDescriptionsRecurringMonthly'] ?? null )
			? $block_attributes['amountDescriptionsRecurringMonthly']
			: array();


		if ( is_array( $block_attributes['amountDescriptionsRecurringMonthly'] ?? null ) ) {
			$tamaroAttributes['amountDescriptionsRecurringQuarterly'] = array();
			foreach ( $block_attributes['amountDescriptionsRecurringMonthly'] as $amount => $description ) {
				$tamaroAttributes['amountDescriptionsRecurringQuarterly'][ $amount * 3 ] = $description;
			}

			$tamaroAttributes['amountDescriptionsRecurringSemestral'] = array();
			foreach ( $block_attributes['amountDescriptionsRecurringMonthly'] as $amount => $description ) {
				$tamaroAttributes['amountDescriptionsRecurringSemestral'][ $amount * 6 ] = $description;
			}
			$tamaroAttributes['amountDescriptionsRecurringYearly'] = array();
			foreach ( $block_attributes['amountDescriptionsRecurringMonthly'] as $amount => $description ) {
				$tamaroAttributes['amountDescriptionsRecurringYearly'][ $amount * 12 ] = $description;
			}

		} 

		$tamaroAttributes['amountDescriptionCustomRecurring'] = is_string( $block_attributes['amountDescriptionCustomRecurring'] ?? null )
			? $block_attributes['amountDescriptionCustomRecurring']
			: '';
	}

	// salesforceCampaignID
	if ( array_key_exists( 'salesforceCampaignID', $block_attributes ) && is_string( $block_attributes['salesforceCampaignID'] ) && ( ! empty( $block_attributes['salesforceCampaignID'] ) ) ) {
		$tamaroAttributes['salesforceCampaignID'] = $block_attributes['salesforceCampaignID'];
	} else {
		$tamaroAttributes['salesforceCampaignID'] = $defaultAttributes['salesforceCampaignID'];
	}

	// salesforceProduct
	$allowedSalesforceProducts = array(
		'Standard Donation',
		'Sponsorship Agriculture',
		'Sponsorship Climate',
		'Sponsorship Fleet',
		'Sponsorship Forest',
		'Sponsorship Ocean'
	);
	if ( array_key_exists( 'salesforceProduct', $block_attributes ) && in_array( $block_attributes['salesforceProduct'], $allowedSalesforceProducts ) ) {
		$tamaroAttributes['salesforceProduct'] = $block_attributes['salesforceProduct'];
	} else {
		$tamaroAttributes['salesforceProduct'] = $defaultAttributes['salesforceProduct'];
	}

	// Custom Fields
	$tamaroAttributes['useCustomFields'] = $block_attributes['useCustomFields'] ?? false;
	$tamaroAttributes['customFieldsPlacement'] = $block_attributes['customFieldsPlacement'] ?? false;
	$tamaroAttributes['customFieldsSectionTitle'] = $block_attributes['customFieldsSectionTitle'] ?? '';
	$tamaroAttributes['customFieldsSectionText'] = $block_attributes['customFieldsSectionText'] ?? '';
	$tamaroAttributes['customFields'] = $block_attributes['customFields'] ?? [];

	// prepare parameters for template
	$params = array( 'tamaroAttributes' => $tamaroAttributes );

	// Set up number format for locale in Twig, causes errors if not properly defined
	global $wp_locale;
	if ( isset( $wp_locale ) && is_object( $wp_locale ) ) {
		if ( ! isset( $wp_locale->number_format ) || ! is_array( $wp_locale->number_format ) ) {
			$wp_locale->number_format = array();
		}
		if ( ! array_key_exists( 'decimal_point', $wp_locale->number_format ) ) {
			$decimal_point = __( 'number_format_decimal_point' );
			$wp_locale->number_format['decimal_point'] = 'number_format_decimal_point' === $decimal_point ? '.' : $decimal_point;
		}
		if ( ! array_key_exists( 'thousands_sep', $wp_locale->number_format ) ) {
			$thousands_sep = __( 'number_format_thousands_sep' );
			$thousands_sep = str_replace( ' ', '&nbsp;', $thousands_sep );
			$wp_locale->number_format['thousands_sep'] = 'number_format_thousands_sep' === $thousands_sep ? ',' : $thousands_sep;
		}
	}

	// output template
	return Timber::compile( __DIR__ . '/templates/tamaro.twig', $params );
}

function multiplyAmounts(string $commaSeparatedAmounts, int $multiplicator)
{
	$amounts = explode(',', $commaSeparatedAmounts);
	$multipliedAmounts = array();

	foreach ($amounts as $amount) {
        $amount_int = intval($amount);
        if ($amount_int > 0) {
            $multipliedAmounts[] = $amount_int * $multiplicator;
        }
	}

	$multipliedCommaSeparatedAmounts = implode(',', $multipliedAmounts);

	return $multipliedCommaSeparatedAmounts;
}
