<?php
/**************************************************************************
 *                                                                        *
 *  Listing Assistant - PromptBuilder                                     *
 *  Builds channel-specific prompts for LLM content generation.           *
 *                                                                        *
 **************************************************************************/

namespace Tygh\Addons\ListingAssistant\Ai;

if (!defined('BOOTSTRAP')) { die('Access denied'); }

class PromptBuilder
{
    /**
     * Build a prompt for generating 5 title variants.
     *
     * @param array  $product Product data array.
     * @param string $channel Target sales channel.
     *
     * @return string
     */
    public function buildTitlePrompt(array $product, $channel)
    {
        $context = $this->buildProductContext($product);
        $channel_guidance = $this->getChannelTitleGuidance($channel);

        return <<<PROMPT
Generate exactly 5 product title variants for the following product listing on {$channel}.

Product Information:
{$context}

Platform Guidelines:
{$channel_guidance}

Generate these 5 specific title styles:
1. SEO Optimized - Include primary keywords, brand name, key attributes
2. Conversion Focused - Emphasize benefits, value proposition, urgency
3. Platform Native - Follow the typical title conventions of {$channel}
4. Short - Concise and punchy, under 60 characters
5. Long - Comprehensive with all relevant details

Output format (use exactly these labels on separate lines):
SEO_OPTIMIZED: [title here]
CONVERSION_FOCUSED: [title here]
PLATFORM_NATIVE: [title here]
SHORT: [title here]
LONG: [title here]

Important: Each title must be unique and actually different in style. Do not use quotation marks around the titles.
PROMPT;
    }

    /**
     * Build a prompt for generating product descriptions.
     *
     * @param array  $product Product data array.
     * @param string $channel Target sales channel.
     * @param string $format  Description format: bullet, long_form, mobile_first.
     *
     * @return string
     */
    public function buildDescriptionPrompt(array $product, $channel, $format)
    {
        $context = $this->buildProductContext($product);
        $format_instruction = $this->getFormatInstruction($format);
        $channel_guidance = $this->getChannelDescriptionGuidance($channel);

        return <<<PROMPT
Generate a product listing description for the following product on {$channel}.

Product Information:
{$context}

Platform Guidelines:
{$channel_guidance}

Format Requirements:
{$format_instruction}

The description must include these sections where applicable:
- Features: Key product features and benefits
- Materials: Material composition and quality details
- Care: Care instructions and maintenance tips
- Dimensions: Size, weight, and measurement details
- Shipping: Shipping and delivery information

Output the description in HTML format. Use appropriate HTML tags (h3, h4, p, ul, li) for structure.
Do not include any preamble or explanation - just output the HTML description content.
PROMPT;
    }

    /**
     * Build a prompt for generating tags.
     *
     * @param array  $product Product data array.
     * @param string $channel Target sales channel.
     *
     * @return string
     */
    public function buildTagPrompt(array $product, $channel)
    {
        $context = $this->buildProductContext($product);
        $tag_limits = $this->getChannelTagLimits($channel);

        return <<<PROMPT
Generate taxonomy tags for the following product listing on {$channel}.

Product Information:
{$context}

Tag Requirements:
{$tag_limits}

Generate tags that:
- Are relevant to the product and its category
- Include a mix of broad and specific terms
- Follow {$channel} search and discovery best practices
- Include common search terms buyers would use
- Do not include the brand name as a tag

Output format: One tag per line, no numbering, no bullet points, no quotes.
PROMPT;
    }

    /**
     * Build a prompt for category recommendations.
     *
     * @param array  $product Product data array.
     * @param string $channel Target sales channel.
     *
     * @return string
     */
    public function buildCategoryPrompt(array $product, $channel)
    {
        $context = $this->buildProductContext($product);

        return <<<PROMPT
Recommend the top 3 most appropriate product category paths for the following product on {$channel}.

Product Information:
{$context}

Use the actual {$channel} category taxonomy. Provide full category paths using " > " as the separator.

Output format: One category path per line, no numbering, no bullet points.
Example format:
Home & Garden > Kitchen & Dining > Drinkware > Mugs

Provide exactly 3 category recommendations, from most specific to most general.
PROMPT;
    }

    /**
     * Build a product context string from product data.
     *
     * @param array $product Product data.
     *
     * @return string
     */
    protected function buildProductContext(array $product)
    {
        $parts = [];

        if (!empty($product['product'])) {
            $parts[] = "Name: " . $product['product'];
        }

        if (!empty($product['full_description'])) {
            $desc = strip_tags($product['full_description']);
            $parts[] = "Description: " . mb_substr($desc, 0, 500);
        } elseif (!empty($product['short_description'])) {
            $parts[] = "Description: " . strip_tags($product['short_description']);
        }

        if (!empty($product['category'])) {
            $parts[] = "Category: " . $product['category'];
        }

        if (!empty($product['company_name'])) {
            $parts[] = "Brand/Vendor: " . $product['company_name'];
        }

        if (!empty($product['price'])) {
            $parts[] = "Price: " . $product['price'];
        }

        if (!empty($product['weight'])) {
            $parts[] = "Weight: " . $product['weight'];
        }

        // Include option names if available
        if (!empty($product['options']) && is_array($product['options'])) {
            $option_names = [];
            foreach ($product['options'] as $opt) {
                if (!empty($opt['option_name'])) {
                    $option_names[] = $opt['option_name'];
                }
            }
            if (!empty($option_names)) {
                $parts[] = "Available Options: " . implode(', ', $option_names);
            }
        }

        return implode("\n", $parts);
    }

    /**
     * Get channel-specific title writing guidance.
     *
     * @param string $channel Channel name.
     *
     * @return string
     */
    protected function getChannelTitleGuidance($channel)
    {
        switch ($channel) {
            case 'etsy':
                return "- Maximum 140 characters\n- Front-load important keywords\n- Include descriptive adjectives\n- Etsy buyers search for specific, descriptive terms\n- Avoid ALL CAPS";

            case 'shopify':
                return "- Maximum 255 characters\n- Clean and professional\n- Include brand name if applicable\n- SEO-friendly with primary keyword near the beginning";

            case 'woocommerce':
                return "- Maximum 200 characters\n- SEO-optimized for Google search\n- Include primary keyword and key attribute\n- Professional and clear";

            default:
                return "- Keep under 200 characters\n- Include primary keywords\n- Clear and descriptive";
        }
    }

    /**
     * Get channel-specific description writing guidance.
     *
     * @param string $channel Channel name.
     *
     * @return string
     */
    protected function getChannelDescriptionGuidance($channel)
    {
        switch ($channel) {
            case 'etsy':
                return "- Write in a warm, personal, artisan tone\n- Etsy buyers value story and craftsmanship\n- Mention handmade or custom aspects\n- Include sizing and material details\n- SEO keywords in first 40 words";

            case 'shopify':
                return "- Professional and brand-consistent\n- Focus on benefits over features\n- Use scannable formatting\n- Include trust signals (quality, guarantee)\n- Mobile-optimized paragraph length";

            case 'woocommerce':
                return "- SEO-optimized for Google\n- Well-structured with headings\n- Include technical specs if applicable\n- Clear call-to-action\n- Keyword-rich but natural";

            default:
                return "- Clear and comprehensive\n- Highlight key features and benefits\n- Include relevant specifications\n- Professional tone";
        }
    }

    /**
     * Get format-specific instructions.
     *
     * @param string $format Format type.
     *
     * @return string
     */
    protected function getFormatInstruction($format)
    {
        switch ($format) {
            case 'bullet':
                return "Use bullet points for key information. Organize into clear sections with headings. Each bullet should be concise (1-2 lines). Use <ul> and <li> tags.";

            case 'long_form':
                return "Write in flowing paragraphs. Use prose style with proper transitions between sections. Each section should have a heading (<h3> or <h4>) followed by 2-3 paragraphs.";

            case 'mobile_first':
                return "Optimize for mobile viewing. Keep paragraphs to 2-3 sentences max. Put the most important information first. Use short bullet points. Total length under 500 words.";

            default:
                return "Use a mix of bullet points and short paragraphs. Organize into clear sections.";
        }
    }

    /**
     * Get channel-specific tag constraints.
     *
     * @param string $channel Channel name.
     *
     * @return string
     */
    protected function getChannelTagLimits($channel)
    {
        switch ($channel) {
            case 'etsy':
                return "- Maximum 13 tags\n- Each tag max 20 characters\n- Multi-word tags are allowed (they count as one tag)\n- Use all 13 tag slots for best visibility\n- Include long-tail search phrases";

            case 'shopify':
                return "- Generate 15-25 relevant tags\n- Tags help with internal search and collections\n- Include product type, material, style, occasion tags";

            case 'woocommerce':
                return "- Generate 10-20 relevant tags\n- Tags are used for filtering and search\n- Include category-related and attribute-related tags";

            default:
                return "- Generate 10-20 relevant tags\n- Include a mix of broad and specific terms";
        }
    }
}
