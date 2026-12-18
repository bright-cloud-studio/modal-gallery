<?php

/**
 * Bright Cloud Studio's Modal Gallery
 *
 * Copyright (C) 2021 Bright Cloud Studio
 *
 * @package    bright-cloud-studio/modal-gallery
 * @link       https://www.brightcloudstudio.com/
 * @license    http://opensource.org/licenses/lgpl-3.0.html
**/


/* Legends */
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['slide_legend']        	= 'Slide Details';
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['hotspot_legend']      	= 'Hotspot Details';
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['caption_legend']      	= 'Caption';
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['category_legend']      = 'Category Details';
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['meta_legend']      	= 'Image Meta';
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['publish_legend']      	= 'Publish';

/* Fields */
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['alias'] 			            = array('Alias', 'Auto-generated alias.');
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['product_name'] 			     = array('Product Name', 'The name of the product');
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['product_inventory'] 	 	= array('Product Inventory', 'The inventory total');

$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['slide_name'] 	       		= array('Slide Name', 'Give this slide a name');
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['slide_image'] 	      		= array('Slide Image', 'Select the image we will use for this particular slide');
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['slide_image_url'] 	    = array(' ', ' ');
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['slide_image_meta'] 	   = array('Slide Image Meta', 'Set the meta details');
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['hotspot_icon'] 	      	= array('Hotspot Icon', 'Insert code for the hotspot links\'s icon');

$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['caption_title'] 	    	= array('Caption Title', 'Shown by the Accordion and Comparison layouts, and required to publish slides in those galleries');
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['caption_body'] 	    	= array('Caption Body', 'Shown by the Accordion layout under the caption title');

$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['hotspot_links']     	 	= array('Hotspot Links', 'These will display as hotspot icons on top of the slide image, when clicked the text will display in a modal');
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['hotspot_x']         	 	= array('Hotspot X', 'X coordinate for the hotspot link on the image');
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['hotspot_y'] 	        	 = array('Hotspot Y', 'Y coordinate for the hotspot link on the image');
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['hotspot_small_title']		= array('Hotspot Small Title', 'Optional small text above the modal title. Leave empty to use the Caption Title');
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['hotspot_title']      		= array('Hotspot Title', 'The text that will be the title for the modal box');
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['hotspot_text']      	 	= array('Hotspot Text', 'The text that will show in the modal box');

$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['category_room'] 	       		  = array('Room Category', 'Select the room categories this slide belongs to');
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['category_product'] 	       		  = array('Product Category', 'Select the product categories this slide belongs to');

$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['published'] 		         = array('Published', 'Show this slide on the website. Slides can be saved as drafts, but need an image, categories and complete hotspots to be published.');

/* Publishing and list */
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['publishMissing']          = 'This slide can\'t be published yet. Missing: %s.';
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['incomplete']              = 'Incomplete';
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['hotspotCount']            = '%s hotspot(s)';
 
 /* Buttons */
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['new']   		 			         = array('New Slide', 'Add a new slide');
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['show']  		 		         	= array('Slide Details', 'Show the details of slide ID %s');
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['edit']  		          			= array('Edit Slide', 'Edit slide ID %s');
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['copy']  		 	         		= array('Copy Slide', 'Copy slide ID %s');
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['cut']  		 	         		= array('Move Slide', 'Move slide ID %s');
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['delete'] 		         			= array('Delete Slide', 'Delete slide ID %s');
$GLOBALS['TL_LANG']['tl_modal_gallery_slide']['toggle'] 			         		= array('Toggle Slide Published', 'Toggle slide ID %s');
