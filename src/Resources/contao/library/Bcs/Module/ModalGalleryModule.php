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

namespace Bcs\Module;

use Bcs\Model\ModalGallery;
use Bcs\Model\ModalGallerySlide;

use Contao\CoreBundle\Util\LocaleUtil;
use Contao\Database;
use Contao\FilesModel;
use Contao\PageModel;
use Contao\System;
use Contao\BackendTemplate;
use Contao\FrontendTemplate;
use Contao\StringUtil;
use Contao\Template;

class ModalGalleryModule extends \Contao\Module
{
    /**
     * Template
     * @var string
     */
    protected $strTemplate = 'modal_gallery_module';
    protected $modal_gallery;

    /**
     * Initialize the object
     *
     * @param \ModuleModel $objModule
     * @param string       $strColumn
     */
    public function __construct($objModule, $strColumn='main')
    {
        parent::__construct($objModule, $strColumn);
    }

    /**
     * Display a wildcard in the back end
     * @return string
     */
    public function generate()
    {
        $request = System::getContainer()->get('request_stack')->getCurrentRequest();

        if ($request && System::getContainer()->get('contao.routing.scope_matcher')->isBackendRequest($request))
        {
            $objTemplate = new \Contao\BackendTemplate('be_wildcard');


            $objTemplate->wildcard = '### ' . mb_strtoupper($GLOBALS['TL_LANG']['FMD']['locations_list'][0]) . ' ###';
            $objTemplate->title    = $this->headline;
            $objTemplate->id       = $this->id;
            $objTemplate->link     = $this->name;
            $objTemplate->href     = 'contao/main.php?do=themes&table=tl_module&act=edit&id=' . $this->id;

            return $objTemplate->parse();
        }
        
        // Change our templates based on the style
        $this->modal_gallery = ModalGallery::findByPk($this->selectedGallery);
        if (!$this->customTpl && $this->modal_gallery !== null)
        {
            $this->strTemplate = 'modal_gallery_module_' . $this->modal_gallery->template_style;
        }
    
        return parent::generate();
    }

    /**
     * Compile the module
     */
    protected function compile()
    {
        
        $style = $this->modal_gallery->template_style;

        // Base CSS. Deliberately no ?v= here: Contao's Template::generateStyleTag()
        // and generateScriptTag() append ?v=<filemtime hash> themselves, but only if
        // the path they are handed is a real file. Appending our own query string
        // makes their file_exists() lookups fail, so they add nothing at all.
        $GLOBALS['TL_CSS']['modal_css'] = 'bundles/bcsmodalgallery/css/modal_gallery.css';

        // CSS is per style; horizontal and vertical share a single script.
        $scripts = array(
            'accordion'  => 'accordion',
            'comparison' => 'comparison',
            'horizontal' => 'horizontal_vertical',
            'vertical'   => 'horizontal_vertical',
        );

        if (isset($scripts[$style]))
        {
            $GLOBALS['TL_CSS']['modal_css_' . $style] = 'bundles/bcsmodalgallery/css/modal_gallery_' . $style . '.css';

            // Keyed by script rather than one shared key, so two galleries of
            // different styles on the same page do not overwrite each other.
            // The explicit null third argument matters: the parameter defaults
            // to false and the auto-mtime branch only runs on === null.
            $GLOBALS['TL_BODY']['modal_js_' . $scripts[$style]] = Template::generateScriptTag(
                'bundles/bcsmodalgallery/js/modal_gallery_' . $scripts[$style] . '.js',
                false,
                null
            );
        }

        // 1) Ensure a gallery is selected
        if (!$this->selectedGallery)
        {
            $this->Template->empty = 'No Slides Found';
            return;
        }

        // 2) Prepare options for sorting
        $options = [
            'order' => 'sorting ASC'
        ];

        // 3) Fetch only slides belonging to the selected gallery AND published
        $objSlides = ModalGallerySlide::findBy(
            ['pid=?', 'published=?'],
            [(int) $this->selectedGallery, '1'],
            $options
        );

        // 4) Bail out if no slides found
        if (!$objSlides)
        {
            $this->Template->empty = 'No Slides Found';
            return;
        }

        $arrThumbs            = [];
        $arrSlides            = [];
        
        $slides_comparison    = [];
        
        $arrCategoriesRoom    = [];
        $arrCategoriesProduct = [];

        $entry_id = 1;
        
        //$modal_gallery = Database::getInstance()->prepare("SELECT * FROM tl_modal_gallery WHERE id=?")->execute($this->selectedGallery);
        
        // Loop through slides
        foreach ($objSlides as $slide)
        {

            // Resolve the path from the selected file so it can never drift from the picker
            $objSlideFile  = FilesModel::findByUuid($slide->slide_image);
            $slideImageUrl = $objSlideFile?->path ?? '';

            $new_slide = [
                'title' => $slide->caption_title,
                'text'  => $slide->caption_body,
                'image' => $slideImageUrl,
                'alt'   => $this->getImageAltText($objSlideFile, $slide->slide_name)
            ];
            
            $hotspot = [];
            $new_slide['hotspots'] = []; // start with an empty array
            foreach (StringUtil::deserialize($slide->hotspot_links, true) as $hotspot_data) {
                $hotspot = [
                    'top'   => $hotspot_data['hotspot_y'] . '%',
                    'left'  => $hotspot_data['hotspot_x'] . '%',
                    'title' => $hotspot_data['hotspot_title'],
                    'body'  => $hotspot_data['hotspot_text'],
                    // Optional; the scripts fall back to the slide's caption title when empty
                    'eyebrow' => trim((string) ($hotspot_data['hotspot_small_title'] ?? '')),
                ];
                $new_slide['hotspots'][] = $hotspot;
            }
            
            $slides_comparison[] = $new_slide;

            $arrSlide = [];

            // Set values for template
            $arrSlide['id']              = $entry_id;
            
            $arrSlide['slide_image']     = $slide->slide_image;
            $arrSlide['slide_name']      = $slide->slide_name;
            $arrSlide['slide_image_url'] = $slideImageUrl;

            $arrSlide['hotspot_links']      = StringUtil::deserialize($slide->hotspot_links, true);
            $arrSlide['categories_room']    = unserialize($slide->category_room);
            $arrSlide['categories_product'] = unserialize($slide->category_product);

            if ($this->modal_gallery)
            {
                $arrSlide['size_thumb']   = unserialize($this->modal_gallery->slide_thumb_image_size);
                $arrSlide['size_slide']   = unserialize($this->modal_gallery->slide_image_size);
                $arrSlide['hotspot_icon'] = $this->modal_gallery->hotspot_icon;
            }

            // Generate thumb template
            $strThumbTpl = ($this->entry_customItemTpl != '' ? $this->entry_customItemTpl : 'item_slide_thumb');
            $objThumbTpl = new \Contao\FrontendTemplate($strThumbTpl);
            $objThumbTpl->setData($arrSlide);
            $arrThumbs[$entry_id] = $objThumbTpl->parse();

            // Generate slide template
            $strSlideTpl = ($this->entry_customItemTpl != '' ? $this->entry_customItemTpl : 'item_slide');
            $objSlideTpl = new \Contao\FrontendTemplate($strSlideTpl);
            $objSlideTpl->setData($arrSlide);
            $arrSlides[$entry_id] = $objSlideTpl->parse();

            $entry_id++;
        }

        // Build “Room” category filter
        $result = Database::getInstance()->prepare("SELECT * FROM tl_category_room")->execute();
        $cat_id = 1;

        while ($result->next())
        {
            if ($result->published)
            {
                $arrCategory = [
                    'id'    => $result->id,
                    'alias' => $result->alias,
                    'name'  => $result->name,
                ];

                $strCatTpl = ($this->entry_customItemTpl != '' ? $this->entry_customItemTpl : 'item_modal_category');
                $objCatTpl = new \Contao\FrontendTemplate($strCatTpl);
                $objCatTpl->setData($arrCategory);
                $arrCategoriesRoom[$cat_id] = $objCatTpl->parse();
                $cat_id++;
            }
        }

        // Build “Product” category filter
        $result = Database::getInstance()->prepare("SELECT * FROM tl_category_product")->execute();
        $cat_id = 1;

        while ($result->next())
        {
            if ($result->published)
            {
                $arrCategory = [
                    'id'    => $result->id,
                    'alias' => $result->alias,
                    'name'  => $result->name,
                ];

                $strCatTpl = ($this->entry_customItemTpl != '' ? $this->entry_customItemTpl : 'item_modal_category');
                $objCatTpl = new \Contao\FrontendTemplate($strCatTpl);
                $objCatTpl->setData($arrCategory);
                $arrCategoriesProduct[$cat_id] = $objCatTpl->parse();
                $cat_id++;
            }
        }

        // Assign to main template
        $this->Template->thumbs            = $arrThumbs;
        $this->Template->slides            = $arrSlides;

        $this->Template->slides_serialized = $jsonResult = json_encode($slides_comparison);
        $this->Template->accordion_active_percentage = $this->modal_gallery->accordion_active_percentage;

        // Comparison canvas — drives the slider's aspect ratio, and so its
        // height. Falls back to 800 x 500 for galleries saved before these
        // fields existed, which is what the script assumed anyway.
        $this->Template->canvas_width  = (int) $this->modal_gallery->comparison_canvas_width  ?: 800;
        $this->Template->canvas_height = (int) $this->modal_gallery->comparison_canvas_height ?: 500;

        // Featured slide — which end starts enlarged and by how much. A zero
        // percentage means "no preference", which the script reads as an even
        // split across every slide.
        $this->Template->featured_side       = $this->modal_gallery->comparison_featured_side ?: 'left';
        $this->Template->featured_percentage = (int) $this->modal_gallery->comparison_featured_percentage;


        $this->Template->categories_room   = $arrCategoriesRoom;
        $this->Template->categories_product= $arrCategoriesProduct;
        
        $this->Template->gallery_style = $this->strTemplate;
        
        //echo "Template: " . $this->strTemplate;
        //die();

    }

    /**
     * Return the alt text for a slide image.
     *
     * Reads the alt from the file's own meta, which is where the AI alt-text
     * package writes, so a slide never carries a second hand-typed copy that
     * can fall out of step. Falls back to the slide name when the file has no
     * alt yet.
     */
    protected function getImageAltText(?FilesModel $objFile, string $strFallback): string
    {
        if (!$objFile)
        {
            return $strFallback;
        }

        // Same lookup order core uses: page language first, then the root fallback
        $arrLocales = [];
        $objPage    = $GLOBALS['objPage'] ?? null;

        if ($objPage instanceof PageModel)
        {
            $arrLocales[] = LocaleUtil::formatAsLocale($objPage->language);

            if ($objPage->rootFallbackLanguage !== null)
            {
                $arrLocales[] = LocaleUtil::formatAsLocale($objPage->rootFallbackLanguage);
            }
        }

        $strAlt = $objFile->getMetadata(...array_unique(array_filter($arrLocales)))?->getAlt() ?? '';

        return $strAlt !== '' ? $strAlt : $strFallback;
    }
}
