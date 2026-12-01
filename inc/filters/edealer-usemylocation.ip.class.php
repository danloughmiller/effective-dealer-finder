<?php

class EffectiveDealer_UseMyLocation_IP_Filter extends EffectiveDealer_Filter
{
    public function __construct($id, $title, $placeholder='')
    {
        parent::__construct($id, $title, $placeholder);
        $this->_renderTitle=false;
    }

    protected function renderElement()
    {
        $html = '<button class="' . implode(' ', $this->getClasses()) . '">' . $this->title . '</button>';
        return $html;
    }

    protected function getClasses($additional = array())
	{
		return array_merge(
			parent::getClasses($additional), 
			array('effective-dealer-use-my-location-filter','effective-dealer-use-my-location-ip-filter')
		);
    }
    
    function constructQuery(&$args, &$tax_query, &$meta_query)
	{
		//if (!empty($this->currentValue))
		//	$args['s'] = $this->currentValue;
	}
}

add_action("wp_ajax_edealer_get_ip_location", "ajax_edealer_get_ip_location");
add_action("wp_ajax_nopriv_edealer_get_ip_location", "ajax_edealer_get_ip_location");

function ajax_edealer_get_ip_location() {
    $ip = $_SERVER['REMOTE_ADDR'];

    // Cache per IP so repeated requests cannot be used to exhaust the ipstack quota.
    $cache_key = 'effdf_iploc_' . md5($ip);
    $location = get_transient($cache_key);

    if ($location === false) {
        $location = edealer_lookup_ip_location($ip);

        if (!empty($location))
            set_transient($cache_key, $location, DAY_IN_SECONDS);
    }

    if (!empty($location))
        echo json_encode($location);

    exit;
}

/**
 * Looks up the approximate location of an IP address via ipstack.
 *
 * @return array|false Array of lat, lng and location, or false on failure.
 */
function edealer_lookup_ip_location($ip) {
    $api_key = apply_filters('EFFDF_IPSTACK_API_KEY', '');
    if (empty($api_key))
        return false;

    // ipstack's free plan does not support https; return 'http' from this filter to opt out.
    $scheme = apply_filters('EFFDF_IPSTACK_SCHEME', 'https');
    $url = $scheme . '://api.ipstack.com/' . $ip . '?access_key=' . rawurlencode($api_key);

    $body = json_decode(wp_remote_retrieve_body(wp_remote_get($url)));
    if (!isset($body->latitude, $body->longitude))
        return false;

    return array(
        'lat'=>$body->latitude,
        'lng'=>$body->longitude,
        'location'=>$body->city . ', ' . $body->region_name
    );
}