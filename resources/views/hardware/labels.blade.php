<!doctype html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Labels</title>
</head>
<body>
    <?php
        $settings->labels_width = $settings->labels_width - $settings->labels_display_sgutter;
        $settings->labels_height = $settings->labels_height - $settings->labels_display_bgutter;

        $qr_size = 0.5;
        $qr_txt_size = $settings->qr_code == '1'
            ? $settings->labels_width - $qr_size - .1
            : $settings->labels_width;
    ?>
    <style>
        body {
            font-family: arial, helvetica, sans-serif;
            width: {{ $settings->labels_pagewidth }}in;
            height: {{ $settings->labels_pageheight }}in;
            margin: {{ $settings->labels_pmargin_top }}in {{ $settings->labels_pmargin_right }}in {{ $settings->labels_pmargin_bottom }}in {{ $settings->labels_pmargin_left }}in;
            font-size: {{ $settings->labels_fontsize }}pt;
        }

        .label {
            width: {{ $settings->labels_width }}in;
            height: {{ $settings->labels_height - 0.1 }}in;
            padding: 0in;
            margin-right: {{ $settings->labels_display_sgutter }}in;
	    margin-top: 2px;
            display: inline-block;
            overflow: hidden;
	    padding-left: .08in;
        }

        .page-break  {
            page-break-after:always;
        }

        div.qr_img {
            width: 0.5in;
            height: 0.5in;
            float: right;
            display: inline-block;
        }

        img.qr_img {
            width: 100%;
            height: 100%;
        }

        img.barcode {
            display: block;
            width: 100%;
            margin-left: auto;
            margin-right: auto;
        }

        .qr_text {
            width: {{ $qr_txt_size }}in;
            height: 0.2in;
            font-family: arial, helvetica, sans-serif;
            padding-right: .01in;
            overflow: hidden !important;
            display: inline-block;
            word-wrap: break-word;
            word-break: break-all;
        }

        div.barcode_container {
            width: 100%;
            display: inline;
        }

        .company-name {
            font-weight: bold;
            font-size: {{ $settings->labels_fontsize + 1 }}pt;
        }

	.hotline {
            margin-bottom: 0.1in;
	    font-size: {{ $settings->labels_fontsize + 1 }}pt;
        }

        .asset-tag {
	    margin-top: 3px;
            font-weight: bold;
            font-size: {{ ($settings->labels_fontsize * 2) + 1 }}pt;
        }

        .next-padding {
            margin: {{ $settings->labels_pmargin_top }}in {{ $settings->labels_pmargin_right }}in {{ $settings->labels_pmargin_bottom }}in {{ $settings->labels_pmargin_left }}in;
        }



        @media print {
            .noprint {
                display: none !important;
            }
            .next-padding {
                margin: {{ $settings->labels_pmargin_top }}in {{ $settings->labels_pmargin_right }}in {{ $settings->labels_pmargin_bottom }}in {{ $settings->labels_pmargin_left }}in;
                font-size: 0;
            }
        }

        @media screen {
            .label {
                outline: .02in black solid; /* outline doesn't occupy space like border does */
            }

            .noprint {
                font-size: 13px;
                padding-bottom: 15px;
            }
        }

            @if ($snipeSettings->custom_css)
                {!! $snipeSettings->show_custom_css() !!}
            @endif
    </style>

    @foreach ($assets as $asset)
	<?php $count++; ?>
    <div class="label">
        @if (($settings->labels_display_company_name=='1') && ($asset->company))
        <div class="pull-left company-name"><strong>{{ $asset->company->name }}</strong></div>
        @endif

        @if ($settings->qr_code=='1')
        <div class="qr_img">
            <img
                src="{{ route('qr_code/common', ['object_type' => 'hardware', 'id' => $asset->id]) }}"
                class="qr_img"
                alt="">
        </div>
        @endif

        @if (($settings->labels_display_tag=='1') && ($asset->asset_tag!=''))
	<div class="pull-left asset-tag">{{ $asset->asset_tag }}</div>
        @endif

        <div class="qr_text">
            @if ($settings->qr_text!='')
            <div class="pull-left"><strong>{{ $settings->qr_text }}</strong></div>
            @endif

            @if (($settings->labels_display_name=='1') && ($asset->name!=''))
            <div class="pull-left"><strong>N:</strong> {{ $asset->name }}</div>
            @endif

            @if (($settings->labels_display_serial=='1') && ($asset->serial!=''))
            <div class="pull-left"><strong>S/N:</strong> {{ $asset->serial }}</div>
            @endif

            @if (($settings->labels_display_model=='1') && ($asset->model->name!=''))
            <div class="pull-left"><strong>MDL:</strong> {{ $asset->model->name }}<br>{{ $asset->model->model_number }}</div>
            @endif
        </div>

        <div class="hotline">
            @if (($settings->labels_display_company_name=='1') && ($asset->company))
                <div class="pull-left company-name">
                    IT-Helpdesk: +49 431-3019-740
                </div>
            @endif
        </div>

        @if ($settings->alt_barcode_enabled == '1' && $settings->label2_1d_type != '')
            <div class="barcode_container">
                <img
                    src="{{ config('app.url') }}/hardware/{{ $asset->id }}/barcode"
                    class="barcode"
                    alt=""
                >
            </div>
        @endif
    </div>

    @if (
        $settings->labels_per_page > 0
        && $count % $settings->labels_per_page == 0
        && $count != count($assets)
    )
        <div class="page-break"></div>
        <div class="next-padding">&nbsp;</div>
    @endif
    @endforeach
</body>
</html>
