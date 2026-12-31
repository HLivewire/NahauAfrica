<!doctype html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $part->title }} · {{ $series->title }} · NahauAfrica</title>
    <link rel="icon" type="image/png" href="{{ asset('uploads/images/logo/broadcast_favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Allura&family=Dancing+Script:wght@400;700&family=Great+Vibes&family=Lato:ital,wght@0,400;0,700;1,400;1,700&family=Lora:ital,wght@0,400;0,700;1,400;1,700&family=Merriweather:ital,wght@0,300;0,400;0,700;1,300;1,400;1,700&family=Montserrat:ital,wght@0,400;0,700;1,400;1,700&family=Nunito+Sans:wght@400;600;700;800&family=Nunito:ital,wght@0,400;0,700;1,400;1,700&family=Open+Sans:ital,wght@0,400;0,700;1,400;1,700&family=Pacifico&family=Playfair+Display:ital,wght@0,400;0,700;1,400;1,700&family=Poppins:ital,wght@0,400;0,700;1,400;1,700&family=Raleway:ital,wght@0,400;0,700;1,400;1,700&family=Roboto+Slab:wght@400;700&family=Roboto:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('adminassets/css/nahau-admin.css') }}?v={{ @filemtime(public_path('adminassets/css/nahau-admin.css')) }}">

    <style>
        :root {
            --wr-bg: #FFFFFF;
            --wr-fg: #1F2937;
            --wr-mut: #6B7280;
            --wr-border: #E5E7EB;
            --wr-pri: #E60000;
            --wr-accent: #E60000;
            --wr-canvas: #FFFFFF;
            --wr-soft: #F9FAFB;
        }
        [data-theme="dark"] {
            --wr-bg: #111827;
            --wr-fg: #F9FAFB;
            --wr-mut: #9CA3AF;
            --wr-border: #374151;
            --wr-canvas: #111827;
            --wr-soft: #1F2937;
        }

        *, *::before, *::after { box-sizing: border-box; }

        html, body {
            background-color: var(--wr-bg);
            color: var(--wr-fg);
            margin: 0;
            padding: 0;
            font-family: 'Nunito Sans', system-ui, -apple-system, sans-serif;
            overflow-x: clip;
            width: 100%;
        }

        /* Top Navigation Bar */
        .nx-writer-bar {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: var(--wr-bg);
            border-bottom: 1.5px solid var(--wr-border);
            min-height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 10px 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        }

        .nx-wb-left {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
            flex: 1 1 auto;
        }

        .nx-back-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            color: var(--wr-fg);
            background: transparent;
            border: 1px solid var(--wr-border);
            text-decoration: none;
            transition: all .2s ease;
            flex-shrink: 0;
        }
        .nx-back-btn:hover {
            background: var(--wr-border);
        }

        .nx-wb-cover {
            width: 32px;
            height: 44px;
            border-radius: 4px;
            object-fit: cover;
            background: #D1D5DB;
            flex-shrink: 0;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .nx-wb-meta {
            min-width: 0;
            flex: 1 1 auto;
            position: relative;
        }

        .nx-series-dropdown-btn {
            background: none;
            border: none;
            padding: 0;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 14px;
            font-weight: 700;
            color: var(--wr-fg);
            max-width: 100%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .nx-series-dropdown-btn span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .nx-series-dropdown-btn:hover {
            color: var(--wr-pri);
        }

        .nx-part-status {
            font-size: 12px;
            color: var(--wr-mut);
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 5px;
            margin-top: 2px;
            line-height: 1.3;
        }
        .nx-status-pill { font-weight: 700; }
        .nx-status-pill.draft { color: #D97706; }
        .nx-status-pill.pub { color: #16A34A; }

        /* Chapters Dropdown Menu */
        .nx-chapters-menu {
            position: absolute;
            top: calc(100% + 10px);
            left: 0;
            width: min(310px, calc(100vw - 28px));
            background: var(--wr-bg);
            border: 1.5px solid var(--wr-border);
            border-radius: 12px;
            box-shadow: 0 12px 32px rgba(0,0,0,0.16);
            display: none;
            z-index: 1100;
            padding: 8px 0;
            max-height: 420px;
            overflow-y: auto;
        }
        .nx-chapters-menu.open { display: block; }
        .nx-cm-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 16px;
            text-decoration: none;
            color: var(--wr-fg);
            border-bottom: 1px solid var(--wr-border);
            transition: background .15s ease;
        }
        .nx-cm-item:hover { background: rgba(0,0,0,0.03); }
        .nx-cm-item.current {
            background: rgba(230, 0, 0, 0.06);
            border-left: 3px solid var(--wr-pri);
        }
        .nx-cm-title {
            font-size: 13.5px;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 200px;
        }
        .nx-cm-sub { font-size: 11.5px; color: var(--wr-mut); }

        /* Right Action Buttons */
        .nx-wb-right {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        .nx-btn-pill {
            position: relative;
            border-radius: 9999px;
            padding: 7px 16px;
            min-height: 36px;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all .2s ease;
            text-decoration: none;
            border: 1.5px solid transparent;
            white-space: nowrap;
        }
        .nx-btn-pill.dark {
            background: #111827;
            color: #FFFFFF;
        }
        .nx-btn-pill.dark:hover { background: #1F2937; }
        .nx-btn-pill.outline {
            background: transparent;
            border-color: var(--wr-border);
            color: var(--wr-fg);
        }
        .nx-btn-pill.outline:hover {
            border-color: #9CA3AF;
            background: rgba(0,0,0,0.02);
        }

        /* Clean spinner-only loading state (word hides completely) */
        .nx-btn-pill.is-loading {
            pointer-events: none;
            color: transparent !important;
        }
        .nx-btn-pill.is-loading > *:not(.nx-btn-spinner) {
            opacity: 0 !important;
            visibility: hidden !important;
        }
        .nx-btn-pill .nx-btn-spinner {
            display: none;
            position: absolute;
            left: 50%;
            top: 50%;
            width: 16px;
            height: 16px;
            margin: -8px 0 0 -8px;
            border: 2px solid rgba(17, 24, 39, 0.25);
            border-top-color: #111827;
            border-radius: 50%;
            animation: nx-spin .65s linear infinite;
        }
        .nx-btn-pill.dark .nx-btn-spinner {
            border-color: rgba(255, 255, 255, 0.32);
            border-top-color: #FFFFFF;
        }
        .nx-btn-pill.is-loading .nx-btn-spinner {
            display: block;
        }

        /* Writing Canvas */
        .nx-writer-canvas {
            max-width: 760px;
            margin: 40px auto 120px;
            padding: 0 28px;
            position: relative;
        }

        /* Chapter Hero Photo Upload Box */
        .nx-photo-hero-wrap {
            margin-bottom: 28px;
            text-align: center;
        }
        .nx-photo-btn {
            background: transparent;
            border: 1.5px dashed var(--wr-border);
            border-radius: 12px;
            padding: 15px 24px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: var(--wr-mut);
            font-size: 13.5px;
            font-weight: 700;
            transition: all .2s ease;
            max-width: 100%;
        }
        .nx-photo-btn:hover {
            border-color: var(--wr-pri);
            color: var(--wr-pri);
            background: rgba(230, 0, 0, 0.03);
        }
        .nx-photo-preview-box {
            position: relative;
            max-width: 100%;
            height: 320px;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid var(--wr-border);
            box-shadow: 0 4px 14px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        .nx-photo-preview-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .nx-photo-remove-btn {
            position: absolute;
            top: 12px;
            right: 12px;
            background: rgba(17,24,39,0.82);
            color: #fff;
            border: none;
            border-radius: 9999px;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            backdrop-filter: blur(4px);
        }

        /* Title Input */
        .nx-title-input {
            width: 100%;
            border: none;
            outline: none;
            background: transparent;
            font-size: 34px;
            font-weight: 800;
            color: var(--wr-fg);
            text-align: center;
            padding: 10px 0;
            margin-bottom: 24px;
            font-family: inherit;
        }
        .nx-title-input::placeholder { color: #9CA3AF; }

        /* =====================================================================
           PREMIUM BLOCK EDITOR + FLOATING LEFT "+" IMAGE POPOVER
           ===================================================================== */
        .nx-block-stage {
            position: relative;
            min-height: 460px;
        }

        /* Floating Left "+" Anchor aligned to active paragraph */
        .nx-plus-anchor {
            position: absolute;
            left: -50px;
            top: 2px;
            z-index: 40;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: top 0.16s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.16s ease;
        }

        .nx-plus-trigger {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            border: 1.5px solid #D1D5DB;
            background: var(--wr-bg);
            color: #4B5563;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            padding: 0;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
            transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.2s ease, color 0.2s ease, background 0.2s ease, box-shadow 0.2s ease;
            flex-shrink: 0;
        }
        .nx-plus-trigger:hover {
            border-color: var(--wr-pri);
            color: var(--wr-pri);
            box-shadow: 0 4px 12px rgba(230, 0, 0, 0.14);
        }
        .nx-plus-anchor.is-open .nx-plus-trigger {
            transform: rotate(45deg);
            border-color: #111827;
            background: #111827;
            color: #FFFFFF;
        }

        .nx-plus-popover {
            display: flex;
            align-items: center;
            gap: 6px;
            background: var(--wr-bg);
            border: 1px solid var(--wr-border);
            border-radius: 9999px;
            padding: 4px 6px;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.14);
            opacity: 0;
            visibility: hidden;
            transform: translateX(-8px) scale(0.95);
            pointer-events: none;
            transition: opacity 0.18s ease, transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), visibility 0s linear 0.18s;
        }
        .nx-plus-anchor.is-open .nx-plus-popover {
            opacity: 1;
            visibility: visible;
            transform: translateX(0) scale(1);
            pointer-events: auto;
            transition: opacity 0.18s ease, transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), visibility 0s;
        }

        .nx-plus-action {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            border: 0;
            background: transparent;
            color: var(--wr-fg);
            font-family: 'Nunito Sans', system-ui, sans-serif;
            font-size: 13px;
            font-weight: 700;
            padding: 6px 12px;
            border-radius: 9999px;
            cursor: pointer;
            white-space: nowrap;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .nx-plus-action:hover {
            background: #FEF2F2;
            color: var(--wr-pri);
        }
        .nx-plus-action svg {
            flex-shrink: 0;
            color: var(--wr-pri);
        }

        /* Story Blocks Container */
        .nx-block-list {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        /* Editable Paragraph Block */
        .nx-p-block {
            position: relative;
            min-height: 36px;
            outline: none;
            font-family: 'Merriweather', Georgia, serif;
            font-size: 19px;
            line-height: 1.85;
            color: var(--wr-fg);
            margin: 0;
            padding: 4px 2px 10px;
            word-break: break-word;
            white-space: pre-wrap;
            border-radius: 6px;
            transition: background 0.15s ease;
        }
        .nx-p-block:empty::before,
        .nx-p-block.is-empty::before {
            content: attr(data-placeholder);
            color: #9CA3AF;
            font-style: italic;
            pointer-events: none;
        }
        .nx-p-block.nx-drop-before::after,
        .nx-img-block.nx-drop-before::after {
            content: '';
            position: absolute;
            left: 0;
            right: 0;
            top: -5px;
            height: 3px;
            background: var(--wr-pri);
            border-radius: 999px;
            box-shadow: 0 0 0 3px rgba(230, 0, 0, 0.18);
            pointer-events: none;
            z-index: 30;
        }
        .nx-p-block.nx-drop-after::after,
        .nx-img-block.nx-drop-after::after {
            content: '';
            position: absolute;
            left: 0;
            right: 0;
            bottom: -5px;
            height: 3px;
            background: var(--wr-pri);
            border-radius: 999px;
            box-shadow: 0 0 0 3px rgba(230, 0, 0, 0.18);
            pointer-events: none;
            z-index: 30;
        }

        /* Movable Inline Image Block */
        .nx-img-block {
            position: relative;
            margin: 18px 0 22px;
            padding: 10px;
            border-radius: 14px;
            border: 1.5px solid var(--wr-border);
            background: var(--wr-soft);
            transition: border-color 0.2s ease, box-shadow 0.2s ease, opacity 0.2s ease, transform 0.2s ease;
            user-select: none;
        }
        .nx-img-block:hover,
        .nx-img-block:focus-within {
            border-color: #CBD5E1;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.08);
        }
        .nx-img-block.is-dragging {
            opacity: 0.48;
            border-color: var(--wr-pri);
            border-style: dashed;
        }

        .nx-img-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 10px;
            padding: 4px 6px;
            background: var(--wr-bg);
            border: 1px solid var(--wr-border);
            border-radius: 10px;
        }

        .nx-img-drag-handle {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 700;
            color: var(--wr-mut);
            cursor: grab;
            padding: 4px 8px;
            border-radius: 6px;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .nx-img-drag-handle:hover {
            background: var(--wr-soft);
            color: var(--wr-fg);
        }
        .nx-img-drag-handle:active { cursor: grabbing; }

        .nx-img-tools {
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .nx-img-tool-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            height: 30px;
            min-width: 30px;
            padding: 0 8px;
            border-radius: 7px;
            border: 1px solid var(--wr-border);
            background: var(--wr-bg);
            color: var(--wr-fg);
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .nx-img-tool-btn:hover {
            border-color: #111827;
            background: #111827;
            color: #FFFFFF;
        }
        .nx-img-tool-btn.danger:hover {
            border-color: #DC2626;
            background: #DC2626;
            color: #FFFFFF;
        }

        .nx-img-frame {
            border-radius: 10px;
            overflow: hidden;
            background: #E5E7EB;
            text-align: center;
        }
        .nx-img-frame img {
            display: block;
            max-width: 100%;
            max-height: 540px;
            width: auto;
            height: auto;
            margin: 0 auto;
            border-radius: 8px;
            pointer-events: none;
        }

        .nx-img-caption {
            margin-top: 10px;
            padding: 6px 10px;
            text-align: center;
            font-family: 'Nunito Sans', system-ui, sans-serif;
            font-size: 13.5px;
            color: var(--wr-mut);
            outline: none;
            border-radius: 6px;
            user-select: text;
        }
        .nx-img-caption:focus {
            background: var(--wr-bg);
            color: var(--wr-fg);
            box-shadow: inset 0 0 0 1px var(--wr-border);
        }
        .nx-img-caption:empty::before {
            content: attr(data-placeholder);
            color: #9CA3AF;
            font-style: italic;
        }

        /* Uploading Placeholder Block */
        .nx-img-uploading {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            padding: 36px 20px;
            margin: 16px 0;
            border-radius: 14px;
            border: 1.5px dashed #CBD5E1;
            background: var(--wr-soft);
            color: var(--wr-mut);
            font-size: 14px;
            font-weight: 700;
        }

        /* Spinner */
        .nx-save-spinner {
            display: inline-block;
            width: 12px;
            height: 12px;
            border: 2px solid rgba(0,0,0,0.15);
            border-radius: 50%;
            border-top-color: var(--wr-pri);
            animation: nx-spin .6s linear infinite;
            vertical-align: middle;
        }
        @keyframes nx-spin {
            to { transform: rotate(360deg); }
        }

        /* Publish Modal */
        .nx-modal-bg {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.55);
            backdrop-filter: blur(4px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .nx-modal-bg.active { display: flex; }
        .nx-modal-card {
            background: var(--wr-bg);
            border-radius: 14px;
            max-width: 480px;
            width: 100%;
            padding: 24px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            border: 1px solid var(--wr-border);
        }
        .nx-prog-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        /* =====================================================================
           SLEEK STICKY TEXT FORMATTING BAR (Font Family 30 Fonts + Bold + Italic)
           ===================================================================== */
        .nx-fmt-bar-wrap {
            position: sticky;
            top: 64px;
            z-index: 950;
            display: flex;
            justify-content: center;
            padding: 10px 16px 6px;
            pointer-events: none;
        }
        .nx-fmt-bar {
            pointer-events: auto;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 8px;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid var(--wr-border);
            border-radius: 9999px;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.08);
            max-width: 100%;
            position: relative;
        }
        [data-theme="dark"] .nx-fmt-bar {
            background: rgba(17, 24, 39, 0.94);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.35);
        }
        .nx-fmt-sep {
            width: 1px;
            height: 20px;
            background: var(--wr-border);
            margin: 0 2px;
            flex-shrink: 0;
        }
        .nx-fmt-font-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 32px;
            padding: 0 12px;
            border-radius: 9999px;
            border: 1px solid transparent;
            background: var(--wr-soft);
            color: var(--wr-fg);
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: all .16s ease;
            max-width: 190px;
        }
        .nx-fmt-font-btn:hover,
        .nx-fmt-font-btn[aria-expanded="true"] {
            border-color: var(--wr-pri);
            color: var(--wr-pri);
            background: var(--wr-bg);
        }
        .nx-fmt-font-btn span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .nx-fmt-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: 1px solid transparent;
            background: transparent;
            color: var(--wr-fg);
            font-family: Georgia, serif;
            font-size: 15px;
            cursor: pointer;
            transition: all .15s ease;
            flex-shrink: 0;
        }
        .nx-fmt-btn:hover {
            background: var(--wr-soft);
            border-color: var(--wr-border);
        }
        .nx-fmt-btn.is-active {
            background: #111827;
            color: #FFFFFF;
            border-color: #111827;
        }
        [data-theme="dark"] .nx-fmt-btn.is-active {
            background: var(--wr-pri);
            border-color: var(--wr-pri);
        }
        .nx-font-popover {
            display: none;
            position: absolute;
            top: calc(100% + 10px);
            left: 50%;
            transform: translateX(-50%);
            width: min(520px, calc(100vw - 24px));
            max-height: 360px;
            overflow-y: auto;
            background: var(--wr-bg);
            border: 1.5px solid var(--wr-border);
            border-radius: 16px;
            box-shadow: 0 20px 44px rgba(15, 23, 42, 0.18);
            padding: 12px;
            z-index: 1200;
        }
        .nx-font-popover.is-open {
            display: block;
        }
        .nx-font-pop-hd {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 2px 4px 10px;
            margin-bottom: 10px;
            border-bottom: 1px solid var(--wr-border);
        }
        .nx-font-pop-hd small {
            font-size: 11.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: var(--wr-mut);
        }
        .nx-font-reset-btn {
            border: 1px solid var(--wr-border);
            background: var(--wr-soft);
            color: var(--wr-fg);
            font-size: 11.5px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 9999px;
            cursor: pointer;
        }
        .nx-font-reset-btn:hover {
            border-color: var(--wr-pri);
            color: var(--wr-pri);
        }
        .nx-font-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 7px;
        }
        .nx-font-opt {
            border: 1px solid var(--wr-border);
            background: var(--wr-bg);
            color: var(--wr-fg);
            border-radius: 10px;
            padding: 9px 8px;
            font-size: 14px;
            line-height: 1.25;
            text-align: center;
            cursor: pointer;
            transition: all .15s ease;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .nx-font-opt:hover {
            border-color: var(--wr-pri);
            background: rgba(230, 0, 0, 0.04);
            color: var(--wr-pri);
            transform: translateY(-1px);
        }
        .nx-font-opt.is-selected {
            border-color: var(--wr-pri);
            background: rgba(230, 0, 0, 0.09);
            color: var(--wr-pri);
            box-shadow: 0 0 0 1px var(--wr-pri);
        }
        @media (max-width: 768px) {
            .nx-fmt-bar-wrap {
                top: auto;
                position: relative;
                padding: 10px 12px 2px;
            }
            .nx-font-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .nx-font-popover {
                max-height: 300px;
            }
        }

        /* =====================================================================
           RESPONSIVE MOBILE & TABLET LAYOUT (Fixes overlapping header on mobile)
           ===================================================================== */
        @media (max-width: 860px) {
            .nx-writer-canvas {
                padding: 0 16px;
            }
            .nx-block-list {
                padding-left: 44px;
            }
            .nx-plus-anchor {
                left: 0;
            }
        }

        @media (max-width: 768px) {
            .nx-writer-bar {
                flex-wrap: wrap;
                padding: 10px 14px;
                gap: 10px;
                height: auto;
            }
            .nx-wb-left {
                flex: 1 1 100%;
                gap: 10px;
            }
            .nx-wb-cover {
                width: 28px;
                height: 38px;
            }
            .nx-wb-right {
                flex: 1 1 100%;
                width: 100%;
                justify-content: space-between;
                padding-top: 8px;
                border-top: 1px solid var(--wr-border);
                gap: 6px;
            }
            .nx-wb-right > .nx-btn-pill {
                flex: 1 1 auto;
                padding: 7px 10px;
                font-size: 13px;
            }
            .nx-writer-canvas {
                margin: 22px auto 96px;
                padding: 0 14px;
            }
            .nx-photo-preview-box {
                height: 210px;
            }
            .nx-title-input {
                font-size: 26px;
                margin-bottom: 18px;
            }
            .nx-p-block {
                font-size: 17px;
                line-height: 1.78;
            }
            .nx-img-drag-label {
                display: none;
            }
            .nx-prog-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 420px) {
            .nx-wb-right > .nx-btn-pill {
                padding: 6px 8px;
                font-size: 12.5px;
            }
            .nx-preview-label {
                display: none;
            }
            .nx-block-list {
                padding-left: 40px;
            }
            .nx-plus-trigger {
                width: 32px;
                height: 32px;
            }
        }
    </style>
</head>
<body>
@php
    $rPrefix = $studioPrefix ?? 'account.story';
    $coverUrl = $series->cover ? media_url($series->cover) : null;
    $partImage = null;
    if (!empty($part->image)) {
        $decoded = json_decode($part->image, true);
        if (is_array($decoded) && !empty($decoded[0])) {
            $partImage = media_url($decoded[0]);
        }
    }
    $isPublished = ($part->status == 1);
@endphp

{{-- Top Writer Navigation Bar --}}
<header class="nx-writer-bar">
    <div class="nx-wb-left">
        {{-- Back arrow to Table of Contents --}}
        <a href="{{ route($rPrefix . '.edit', ['id' => $series->id, 'tab' => 'contents']) }}" class="nx-back-btn" title="Back to Table of Contents" aria-label="Back to Table of Contents">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="15 18 9 12 15 6"></polyline>
            </svg>
        </a>

        {{-- Book cover thumbnail --}}
        @if($coverUrl)
            <img src="{{ $coverUrl }}" alt="{{ $series->title }}" class="nx-wb-cover">
        @else
            <div class="nx-wb-cover" style="display:grid;place-items:center;font-size:12px;font-weight:800;color:#6B7280">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
            </div>
        @endif

        {{-- Series dropdown & part metadata --}}
        <div class="nx-wb-meta">
            <button type="button" class="nx-series-dropdown-btn" id="btnChaptersToggle" aria-haspopup="true" aria-expanded="false">
                <span>{{ $series->title }}</span>
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" style="flex-shrink:0"><polyline points="6 9 12 15 18 9"/></svg>
            </button>

            <div class="nx-part-status">
                <span class="nx-status-pill {{ $isPublished ? 'pub' : 'draft' }}" id="statusPill">
                    {{ $isPublished ? 'Published' : 'Draft' }}
                </span>
                <span>·</span>
                <span id="wordCountLabel">{{ $wordCount }} Words</span>
                <span>·</span>
                <span id="saveStatusLabel">Saved</span>
            </div>

            {{-- Chapters Dropdown Menu --}}
            <div class="nx-chapters-menu" id="chaptersMenu">
                <div style="padding:8px 16px 6px;font-size:11px;font-weight:800;color:var(--wr-mut);text-transform:uppercase;letter-spacing:0.5px">
                    All Chapters ({{ $chapters->count() }})
                </div>
                @foreach($chapters as $ch)
                    @php
                        $isCurrent = ($ch->id == $part->id);
                        $chDate = $ch->updated_at ? $ch->updated_at->format('M d, Y') : now()->format('M d, Y');
                    @endphp
                    <a href="{{ route($rPrefix . '.partWrite', [$series->id, $ch->id]) }}" class="nx-cm-item {{ $isCurrent ? 'current' : '' }}">
                        <div style="min-width:0;flex:1">
                            <div class="nx-cm-title">{{ $ch->title }}</div>
                            <div class="nx-cm-sub">{{ $ch->status == 1 ? 'Published' : 'Draft' }} - {{ $chDate }}</div>
                        </div>
                        @if($isCurrent)
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#0D9488" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0"><polyline points="20 6 9 17 4 12"/></svg>
                        @endif
                    </a>
                @endforeach

                <div style="padding:10px 16px;border-top:1px solid var(--wr-border);margin-top:4px">
                    <form method="post" action="{{ route($rPrefix . '.partCreate', $series->id) }}">
                        @csrf
                        <button type="submit" class="nx-btn-pill dark" style="width:100%;background:var(--wr-pri);justify-content:center;padding:8px 14px">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            <span>New Part</span>
                            <span class="nx-btn-spinner" aria-hidden="true"></span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Right Action Buttons: Publish, Save, Preview, More --}}
    <div class="nx-wb-right">
        <button type="button" class="nx-btn-pill dark" id="btnOpenPublishModal">
            <span>{{ $isPublished ? 'Update & Publish' : 'Publish' }}</span>
            <span class="nx-btn-spinner" aria-hidden="true"></span>
        </button>

        <button type="button" class="nx-btn-pill outline" id="btnManualSave">
            <span id="saveBtnText">Save</span>
            <span class="nx-btn-spinner" aria-hidden="true"></span>
        </button>

        <a href="{{ route($rPrefix . '.readerPreview', [$series->id, $part->id]) }}" target="_blank" class="nx-btn-pill outline" title="View as reader">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            <span class="nx-preview-label">Preview</span>
        </a>

        <div style="position:relative;flex-shrink:0">
            <button type="button" class="nx-btn-pill outline" id="btnMoreOptions" style="padding:7px 10px" title="More Options" aria-label="More Options">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/><circle cx="5" cy="12" r="2"/></svg>
            </button>
            <div id="moreOptionsMenu" style="display:none;position:absolute;right:0;top:calc(100% + 8px);width:190px;background:var(--wr-bg);border:1.5px solid var(--wr-border);border-radius:10px;box-shadow:0 8px 20px rgba(0,0,0,0.12);padding:6px 0;z-index:1100">
                <a href="{{ route($rPrefix . '.readerPreview', [$series->id, $part->id]) }}" target="_blank" style="display:flex;align-items:center;gap:8px;padding:8px 16px;font-size:13px;color:var(--wr-fg);text-decoration:none">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    <span>View as reader</span>
                </a>
                <a href="{{ route($rPrefix . '.edit', ['id' => $series->id, 'tab' => 'details']) }}" style="display:flex;align-items:center;gap:8px;padding:8px 16px;font-size:13px;color:var(--wr-fg);text-decoration:none">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                    <span>Story Details</span>
                </a>
                <form method="post" action="{{ route($rPrefix . '.partDelete', $part->id) }}" id="formDeletePart">
                    @csrf
                    @method('DELETE')
                    <button type="button" id="btnDeletePart" style="width:100%;text-align:left;background:none;border:none;display:flex;align-items:center;gap:8px;padding:8px 16px;font-size:13px;color:#DC2626;cursor:pointer">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        <span>Delete Part</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>

{{-- Sleek Sticky Formatting Pill Bar: 30 Font Families + Bold + Italic --}}
<div class="nx-fmt-bar-wrap" id="fmtBarWrap">
    <div class="nx-fmt-bar" id="fmtBar" role="toolbar" aria-label="Text formatting">
        <button type="button" class="nx-fmt-font-btn" id="btnFontPicker" aria-haspopup="true" aria-expanded="false" title="Choose font family">
            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="4 7 4 4 20 4 20 7"/><line x1="9" y1="20" x2="15" y2="20"/><line x1="12" y1="4" x2="12" y2="20"/></svg>
            <span id="fmtFontLabel">Font Family</span>
            <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
        </button>

        <span class="nx-fmt-sep" aria-hidden="true"></span>

        <button type="button" class="nx-fmt-btn" id="btnFmtBold" title="Bold (Ctrl+B)" aria-label="Bold" aria-pressed="false" style="font-weight:800">B</button>
        <button type="button" class="nx-fmt-btn" id="btnFmtItalic" title="Italic (Ctrl+I)" aria-label="Italic" aria-pressed="false" style="font-style:italic;font-weight:700">I</button>

        <div class="nx-font-popover" id="fontPopover" role="menu" aria-label="Select font family">
            <div class="nx-font-pop-hd">
                <small>Choose Font Family (30 Fonts)</small>
                <button type="button" class="nx-font-reset-btn" id="btnResetFont">Default</button>
            </div>
            <div class="nx-font-grid" id="fontGrid">
                @php
                    $studioFonts = [
                        ['Arial', "Arial, Helvetica, sans-serif"],
                        ['Verdana', "Verdana, Geneva, sans-serif"],
                        ['Tahoma', "Tahoma, Geneva, sans-serif"],
                        ['Times New Roman', "'Times New Roman', Times, serif"],
                        ['Georgia', "Georgia, serif"],
                        ['Courier New', "'Courier New', Courier, monospace"],
                        ['Comic Sans MS', "'Comic Sans MS', cursive, sans-serif"],
                        ['Trebuchet MS', "'Trebuchet MS', Helvetica, sans-serif"],
                        ['Impact', "Impact, Charcoal, sans-serif"],
                        ['Arial Black', "'Arial Black', Gadget, sans-serif"],
                        ['Lucida Sans', "'Lucida Sans', 'Lucida Sans Unicode', sans-serif"],
                        ['Calibri', "Calibri, 'Gill Sans', sans-serif"],
                        ['Garamond', "Garamond, 'Times New Roman', serif"],
                        ['Palatino Linotype', "'Palatino Linotype', 'Book Antiqua', Palatino, serif"],
                        ['Book Antiqua', "'Book Antiqua', Palatino, serif"],
                        ['Playfair Display', "'Playfair Display', Georgia, serif"],
                        ['Merriweather', "'Merriweather', Georgia, serif"],
                        ['Lora', "'Lora', Georgia, serif"],
                        ['Montserrat', "'Montserrat', sans-serif"],
                        ['Poppins', "'Poppins', sans-serif"],
                        ['Roboto', "'Roboto', sans-serif"],
                        ['Open Sans', "'Open Sans', sans-serif"],
                        ['Lato', "'Lato', sans-serif"],
                        ['Raleway', "'Raleway', sans-serif"],
                        ['Nunito', "'Nunito', sans-serif"],
                        ['Roboto Slab', "'Roboto Slab', Georgia, serif"],
                        ['Dancing Script', "'Dancing Script', cursive"],
                        ['Great Vibes', "'Great Vibes', cursive"],
                        ['Pacifico', "'Pacifico', cursive"],
                        ['Allura', "'Allura', cursive"],
                    ];
                @endphp
                @foreach($studioFonts as [$fName, $fCss])
                    <button type="button" class="nx-font-opt" data-font-name="{{ $fName }}" data-font-css="{{ $fCss }}" style="font-family:{{ $fCss }}" role="menuitem">
                        {{ $fName }}
                    </button>
                @endforeach
            </div>
        </div>
    </div>
</div>

{{-- Main Writing Canvas --}}
<main class="nx-writer-canvas">
    {{-- Photo Upload & Preview Section (Chapter Cover Photo) --}}
    <div class="nx-photo-hero-wrap">
        <input type="file" id="chapterPhotoInput" accept="image/*" style="display:none">

        <div id="photoPreviewBox" class="nx-photo-preview-box" style="{{ $partImage ? '' : 'display:none' }}">
            <img id="photoPreviewImg" src="{{ $partImage ?: '' }}" alt="Chapter image">
            <button type="button" class="nx-photo-remove-btn" id="btnRemovePhoto">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                <span>Remove photo</span>
            </button>
        </div>

        <div id="photoTriggerBox" style="{{ $partImage ? 'display:none' : '' }}">
            <button type="button" class="nx-photo-btn" id="btnTriggerPhoto">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                    <circle cx="8.5" cy="8.5" r="1.5"/>
                    <polyline points="21 15 16 10 5 21"/>
                </svg>
                <span>Add a photo to this chapter</span>
            </button>
        </div>
    </div>

    {{-- Centered Chapter Title Input --}}
    <input type="text" id="partTitleInput" class="nx-title-input" value="{{ $part->title }}" placeholder="Untitled Part" autocomplete="off">

    {{-- Premium Block-Based Story Editor with Left "+" Image Popover & Movable Images --}}
    <div class="nx-block-stage" id="blockStage">
        <input type="file" id="inlineImgInput" accept="image/*" style="display:none">

        {{-- Floating Left "+" Button + Popover Menu --}}
        <div class="nx-plus-anchor" id="plusAnchor">
            <button type="button" class="nx-plus-trigger" id="plusTrigger" aria-label="Insert media in this paragraph" aria-expanded="false" title="Insert image">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
            </button>
            <div class="nx-plus-popover" id="plusPopover" role="menu">
                <button type="button" class="nx-plus-action" id="btnInsertInlineImage" role="menuitem">
                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                        <circle cx="8.5" cy="8.5" r="1.5"></circle>
                        <polyline points="21 15 16 10 5 21"></polyline>
                    </svg>
                    <span>Add image</span>
                </button>
            </div>
        </div>

        {{-- Story Blocks (Paragraphs + Movable Figures) --}}
        <div class="nx-block-list" id="storyBlocks" aria-label="Story body"></div>

        {{-- Hidden serialized value synced on every edit --}}
        <textarea id="partBodyEditor" style="display:none" aria-hidden="true">{{ $part->description }}</textarea>
    </div>
</main>

{{-- Publish Chapter Modal --}}
<div class="nx-modal-bg" id="publishModal">
    <div class="nx-modal-card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
            <h3 style="margin:0;font-size:18px;color:var(--wr-fg)">Publish Chapter</h3>
            <button type="button" id="btnClosePublishModal" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--wr-mut)">&times;</button>
        </div>

        <form method="post" action="{{ route($rPrefix . '.partPublish', $part->id) }}" id="formPublishChapter">
            @csrf
            <input type="hidden" name="title" id="pubHiddenTitle" value="{{ $part->title }}">
            <input type="hidden" name="description" id="pubHiddenBody" value="{{ $part->description }}">

            <div style="margin-bottom:18px">
                <label style="display:block;font-size:13.5px;font-weight:700;margin-bottom:8px">Story Progression State</label>
                <div class="nx-prog-grid">
                    <label style="display:flex;align-items:center;gap:10px;padding:12px 14px;border:1.5px solid var(--wr-border);border-radius:8px;cursor:pointer">
                        <input type="radio" name="progression" value="ongoing" @checked(($series->progression ?: 'ongoing') === 'ongoing') style="accent-color:var(--wr-pri)">
                        <div>
                            <b style="font-size:13px;display:block">Ongoing Story</b>
                            <span style="font-size:11.5px;color:var(--wr-mut)">More chapters to come</span>
                        </div>
                    </label>
                    <label style="display:flex;align-items:center;gap:10px;padding:12px 14px;border:1.5px solid var(--wr-border);border-radius:8px;cursor:pointer">
                        <input type="radio" name="progression" value="completed" @checked($series->progression === 'completed') style="accent-color:var(--wr-pri)">
                        <div>
                            <b style="font-size:13px;display:block">Complete Story</b>
                            <span style="font-size:11.5px;color:var(--wr-mut)">Final chapter finished</span>
                        </div>
                    </label>
                </div>
            </div>

            <div style="background:rgba(230,0,0,0.05);border:1px solid rgba(230,0,0,0.22);border-radius:8px;padding:12px 16px;margin-bottom:20px;font-size:12.5px;color:#7F1D1D">
                <b>Publication Notice:</b> Submitting this chapter sends it to the Editor-in-Chief for review and approval before going live on Nahau Africa.
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px">
                <button type="button" class="nx-btn-pill outline" id="btnCancelPublish">Cancel</button>
                <button type="submit" class="nx-btn-pill dark" id="btnConfirmPublish" style="background:#111827">
                    <span>Publish Now</span>
                    <span class="nx-btn-spinner" aria-hidden="true"></span>
                </button>
            </div>
        </form>
    </div>
</div>

<script src="{{ asset('adminassets/plugins/sweetalert2/sweetalert2.all.min.js') }}"></script>
<script>
(function() {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const saveUrl = "{{ route($rPrefix . '.partSave', $part->id) }}";
    const uploadInlineUrl = "{{ route($rPrefix . '.partUploadImage', $part->id) }}";

    const titleInput = document.getElementById('partTitleInput');
    const bodyEditor = document.getElementById('partBodyEditor');
    const blockStage = document.getElementById('blockStage');
    const storyBlocks = document.getElementById('storyBlocks');
    const plusAnchor = document.getElementById('plusAnchor');
    const plusTrigger = document.getElementById('plusTrigger');
    const btnInsertInlineImage = document.getElementById('btnInsertInlineImage');
    const inlineImgInput = document.getElementById('inlineImgInput');

    const saveStatusLabel = document.getElementById('saveStatusLabel');
    const wordCountLabel = document.getElementById('wordCountLabel');
    const btnManualSave = document.getElementById('btnManualSave');
    const saveBtnText = document.getElementById('saveBtnText');

    const photoInput = document.getElementById('chapterPhotoInput');
    const btnTriggerPhoto = document.getElementById('btnTriggerPhoto');
    const photoTriggerBox = document.getElementById('photoTriggerBox');
    const photoPreviewBox = document.getElementById('photoPreviewBox');
    const photoPreviewImg = document.getElementById('photoPreviewImg');
    const btnRemovePhoto = document.getElementById('btnRemovePhoto');

    const btnChaptersToggle = document.getElementById('btnChaptersToggle');
    const chaptersMenu = document.getElementById('chaptersMenu');
    const btnMoreOptions = document.getElementById('btnMoreOptions');
    const moreOptionsMenu = document.getElementById('moreOptionsMenu');

    const btnOpenPublishModal = document.getElementById('btnOpenPublishModal');
    const publishModal = document.getElementById('publishModal');
    const btnClosePublishModal = document.getElementById('btnClosePublishModal');
    const btnCancelPublish = document.getElementById('btnCancelPublish');
    const formPublishChapter = document.getElementById('formPublishChapter');
    const btnConfirmPublish = document.getElementById('btnConfirmPublish');
    const pubHiddenTitle = document.getElementById('pubHiddenTitle');
    const pubHiddenBody = document.getElementById('pubHiddenBody');

    let pendingPhotoFile = null;
    let autoSaveTimer = null;
    let isSaving = false;
    let activeParagraph = null;
    let draggedBlock = null;
    let savedRange = null;

    // SweetAlert2 Delete Chapter Confirmation (no native browser confirm)
    const btnDeletePart = document.getElementById('btnDeletePart');
    const formDeletePart = document.getElementById('formDeletePart');
    if (btnDeletePart && formDeletePart) {
        btnDeletePart.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            moreOptionsMenu.style.display = 'none';
            if (window.Swal) {
                Swal.fire({
                    title: 'Delete this chapter?',
                    text: 'This chapter and its content will be permanently removed. This action cannot be undone.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#E60000',
                    cancelButtonColor: '#6B7280',
                    confirmButtonText: 'Yes, delete chapter',
                    cancelButtonText: 'Cancel',
                    reverseButtons: true
                }).then(function(result) {
                    if (result.isConfirmed) {
                        formDeletePart.submit();
                    }
                });
            } else {
                formDeletePart.submit();
            }
        });
    }

    // -------------------------------------------------------------------------
    // Formatting Toolbar (30 Font Families + Bold + Italic)
    // -------------------------------------------------------------------------
    const btnFontPicker = document.getElementById('btnFontPicker');
    const fontPopover = document.getElementById('fontPopover');
    const fmtFontLabel = document.getElementById('fmtFontLabel');
    const btnResetFont = document.getElementById('btnResetFont');
    const btnFmtBold = document.getElementById('btnFmtBold');
    const btnFmtItalic = document.getElementById('btnFmtItalic');
    const fontOptBtns = Array.prototype.slice.call(document.querySelectorAll('.nx-font-opt'));

    function closeFontPopover() {
        if (fontPopover) fontPopover.classList.remove('is-open');
        if (btnFontPicker) btnFontPicker.setAttribute('aria-expanded', 'false');
    }

    function isInsideStoryBlocks(node) {
        return !!(node && storyBlocks && storyBlocks.contains(node));
    }

    function captureSelection() {
        const sel = window.getSelection();
        if (sel && sel.rangeCount > 0) {
            const r = sel.getRangeAt(0);
            if (isInsideStoryBlocks(r.commonAncestorContainer)) {
                savedRange = r.cloneRange();
                let n = r.startContainer;
                while (n && n !== storyBlocks) {
                    if (n.nodeType === 1 && n.classList.contains('nx-p-block')) {
                        activeParagraph = n;
                        break;
                    }
                    n = n.parentNode;
                }
            }
        }
    }

    function restoreSelection() {
        if (!savedRange) return false;
        if (!isInsideStoryBlocks(savedRange.commonAncestorContainer)) return false;
        try {
            const sel = window.getSelection();
            sel.removeAllRanges();
            sel.addRange(savedRange);
            return true;
        } catch (err) {
            return false;
        }
    }

    function updateFormatState() {
        try {
            const isB = document.queryCommandState('bold');
            const isI = document.queryCommandState('italic');
            if (btnFmtBold) {
                btnFmtBold.classList.toggle('is-active', !!isB);
                btnFmtBold.setAttribute('aria-pressed', isB ? 'true' : 'false');
            }
            if (btnFmtItalic) {
                btnFmtItalic.classList.toggle('is-active', !!isI);
                btnFmtItalic.setAttribute('aria-pressed', isI ? 'true' : 'false');
            }
        } catch (err) {}

        // Detect active font family on current selection or active paragraph
        let detectedFont = '';
        const sel = window.getSelection();
        let node = (sel && sel.rangeCount > 0 && isInsideStoryBlocks(sel.anchorNode))
            ? sel.anchorNode
            : activeParagraph;
        while (node && node !== storyBlocks) {
            if (node.nodeType === 1 && node.style && node.style.fontFamily) {
                detectedFont = node.style.fontFamily.replace(/['"]/g, '').split(',')[0].trim();
                break;
            }
            node = node.parentNode;
        }
        if (fmtFontLabel) {
            fmtFontLabel.textContent = detectedFont || 'Font Family';
            fmtFontLabel.style.fontFamily = detectedFont ? ("'" + detectedFont + "', inherit") : '';
        }
        fontOptBtns.forEach(function(b) {
            const nm = b.getAttribute('data-font-name') || '';
            b.classList.toggle('is-selected', detectedFont !== '' && nm.toLowerCase() === detectedFont.toLowerCase());
        });
    }

    document.addEventListener('selectionchange', function() {
        captureSelection();
        updateFormatState();
    });

    if (btnFmtBold) {
        btnFmtBold.addEventListener('mousedown', function(e) { e.preventDefault(); });
        btnFmtBold.addEventListener('click', function() {
            closeFontPopover();
            if (!restoreSelection() && activeParagraph) activeParagraph.focus();
            document.execCommand('bold', false, null);
            captureSelection();
            updateFormatState();
            syncAndCount();
            scheduleAutoSave();
        });
    }

    if (btnFmtItalic) {
        btnFmtItalic.addEventListener('mousedown', function(e) { e.preventDefault(); });
        btnFmtItalic.addEventListener('click', function() {
            closeFontPopover();
            if (!restoreSelection() && activeParagraph) activeParagraph.focus();
            document.execCommand('italic', false, null);
            captureSelection();
            updateFormatState();
            syncAndCount();
            scheduleAutoSave();
        });
    }

    if (btnFontPicker && fontPopover) {
        btnFontPicker.addEventListener('mousedown', function(e) {
            e.preventDefault();
            captureSelection();
        });
        btnFontPicker.addEventListener('click', function(e) {
            e.stopPropagation();
            const opening = !fontPopover.classList.contains('is-open');
            chaptersMenu.classList.remove('open');
            moreOptionsMenu.style.display = 'none';
            closePlusMenu();
            if (opening) {
                fontPopover.classList.add('is-open');
                btnFontPicker.setAttribute('aria-expanded', 'true');
            } else {
                closeFontPopover();
            }
        });
        fontPopover.addEventListener('click', function(e) { e.stopPropagation(); });
    }

    function applyFontFamily(fontName, fontCss) {
        closeFontPopover();
        const hadRange = restoreSelection();
        const sel = window.getSelection();
        const hasSelectionText = hadRange && sel && sel.rangeCount > 0 && !sel.isCollapsed &&
            isInsideStoryBlocks(sel.getRangeAt(0).commonAncestorContainer);

        if (hasSelectionText) {
            const range = sel.getRangeAt(0);
            const frag = range.extractContents();
            // Strip nested font-family spans inside the selected fragment for clean markup
            frag.querySelectorAll('span').forEach(function(sp) {
                if (sp.style && sp.style.fontFamily) {
                    sp.style.fontFamily = '';
                    if (!sp.getAttribute('style') || sp.getAttribute('style').trim() === '') {
                        sp.removeAttribute('style');
                    }
                }
            });
            if (fontCss) {
                const span = document.createElement('span');
                span.style.fontFamily = fontCss;
                span.appendChild(frag);
                range.insertNode(span);
                const newRange = document.createRange();
                newRange.selectNodeContents(span);
                sel.removeAllRanges();
                sel.addRange(newRange);
            } else {
                const wrapper = document.createElement('span');
                wrapper.appendChild(frag);
                const nodes = Array.from(wrapper.childNodes);
                let lastInserted = null;
                nodes.forEach(function(nd) {
                    range.insertNode(nd);
                    range.setStartAfter(nd);
                    range.collapse(true);
                    lastInserted = nd;
                });
                if (lastInserted) {
                    const r2 = document.createRange();
                    r2.setStartAfter(lastInserted);
                    r2.collapse(true);
                    sel.removeAllRanges();
                    sel.addRange(r2);
                }
            }
        } else {
            // No text highlighted: apply font cleanly to the active paragraph
            const targetP = activeParagraph || storyBlocks.querySelector('.nx-p-block');
            if (targetP) {
                targetP.style.fontFamily = fontCss || '';
                if (!fontCss) {
                    targetP.querySelectorAll('span').forEach(function(sp) {
                        if (sp.style && sp.style.fontFamily) sp.style.fontFamily = '';
                    });
                }
                targetP.focus();
            }
        }

        captureSelection();
        updateFormatState();
        syncAndCount();
        scheduleAutoSave();
    }

    fontOptBtns.forEach(function(btn) {
        btn.addEventListener('mousedown', function(e) { e.preventDefault(); });
        btn.addEventListener('click', function() {
            applyFontFamily(btn.getAttribute('data-font-name') || '', btn.getAttribute('data-font-css') || '');
        });
    });

    if (btnResetFont) {
        btnResetFont.addEventListener('mousedown', function(e) { e.preventDefault(); });
        btnResetFont.addEventListener('click', function() {
            applyFontFamily('', '');
        });
    }

    // -------------------------------------------------------------------------
    // Dropdown Toggles
    // -------------------------------------------------------------------------
    btnChaptersToggle.addEventListener('click', function(e) {
        e.stopPropagation();
        chaptersMenu.classList.toggle('open');
        moreOptionsMenu.style.display = 'none';
        closePlusMenu();
    });
    btnMoreOptions.addEventListener('click', function(e) {
        e.stopPropagation();
        moreOptionsMenu.style.display = (moreOptionsMenu.style.display === 'block') ? 'none' : 'block';
        chaptersMenu.classList.remove('open');
        closePlusMenu();
    });
    document.addEventListener('click', function(e) {
        chaptersMenu.classList.remove('open');
        moreOptionsMenu.style.display = 'none';
        if (!plusAnchor.contains(e.target)) {
            closePlusMenu();
        }
        if (fontPopover && !fontPopover.contains(e.target) && (!btnFontPicker || !btnFontPicker.contains(e.target))) {
            closeFontPopover();
        }
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeFontPopover();
            closePlusMenu();
        }
    });
    chaptersMenu.addEventListener('click', function(e) { e.stopPropagation(); });
    moreOptionsMenu.addEventListener('click', function(e) { e.stopPropagation(); });

    // -------------------------------------------------------------------------
    // Plus Popover Positioning & Interaction
    // -------------------------------------------------------------------------
    function openPlusMenu() {
        plusAnchor.classList.add('is-open');
        plusTrigger.setAttribute('aria-expanded', 'true');
    }
    function closePlusMenu() {
        plusAnchor.classList.remove('is-open');
        plusTrigger.setAttribute('aria-expanded', 'false');
    }
    function positionPlusAt(el) {
        const target = el || activeParagraph || storyBlocks.querySelector('.nx-p-block');
        if (!target) return;
        activeParagraph = target;
        const stageRect = blockStage.getBoundingClientRect();
        const targetRect = target.getBoundingClientRect();
        const topOffset = Math.max(0, (targetRect.top - stageRect.top) + 3);
        plusAnchor.style.top = topOffset + 'px';
    }

    plusTrigger.addEventListener('click', function(e) {
        e.stopPropagation();
        if (plusAnchor.classList.contains('is-open')) {
            closePlusMenu();
        } else {
            openPlusMenu();
        }
    });

    btnInsertInlineImage.addEventListener('click', function(e) {
        e.stopPropagation();
        closePlusMenu();
        inlineImgInput.value = '';
        inlineImgInput.click();
    });

    // -------------------------------------------------------------------------
    // Block Factories (Paragraphs & Movable Image Figures)
    // -------------------------------------------------------------------------
    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function refreshPlaceholders() {
        const paras = storyBlocks.querySelectorAll('.nx-p-block');
        paras.forEach(function(p, idx) {
            const isEmpty = (p.textContent || '').replace(/\u00a0/g, '').trim() === '';
            p.classList.toggle('is-empty', isEmpty);
            p.setAttribute('data-placeholder', idx === 0 && storyBlocks.children.length === 1 ? 'Type your text...' : (isEmpty && p === document.activeElement ? 'Type your text...' : ''));
        });
    }

    function ensureTrailingParagraph() {
        const last = storyBlocks.lastElementChild;
        if (!last || !last.classList.contains('nx-p-block')) {
            const p = createParagraphBlock('');
            storyBlocks.appendChild(p);
        }
    }

    function focusCaretAtEnd(el) {
        if (!el) return;
        el.focus();
        try {
            const range = document.createRange();
            range.selectNodeContents(el);
            range.collapse(false);
            const sel = window.getSelection();
            sel.removeAllRanges();
            sel.addRange(range);
        } catch (err) {}
    }

    function safeFontCss(val) {
        const cleaned = String(val || '').replace(/[^a-zA-Z0-9\s,'"-]/g, '').trim();
        return cleaned.length <= 120 ? cleaned : '';
    }

    /** Cleanly serialize inline formatting inside a paragraph (keeps ONLY Bold, Italic, Font Family, and BR). */
    function sanitizeInlineNode(node) {
        if (node.nodeType === 3) {
            return escapeHtml(node.nodeValue || '');
        }
        if (node.nodeType !== 1) {
            return '';
        }
        const tag = node.tagName.toLowerCase();
        if (tag === 'br') {
            return '<br>';
        }
        let inner = '';
        Array.from(node.childNodes).forEach(function(ch) {
            inner += sanitizeInlineNode(ch);
        });
        if (inner === '') return '';

        const st = node.style || {};
        const ff = safeFontCss(st.fontFamily || '');
        const fw = String(st.fontWeight || '').toLowerCase();
        const fs = String(st.fontStyle || '').toLowerCase();
        const isBold = (tag === 'strong' || tag === 'b' || fw === 'bold' || (parseInt(fw, 10) >= 600));
        const isItalic = (tag === 'em' || tag === 'i' || fs === 'italic');

        let out = inner;
        if (isItalic) out = '<em>' + out + '</em>';
        if (isBold) out = '<strong>' + out + '</strong>';
        if (ff) out = '<span style="font-family:' + escapeHtml(ff) + '">' + out + '</span>';
        return out;
    }

    function serializeParagraphInner(pEl) {
        let html = '';
        Array.from(pEl.childNodes).forEach(function(ch) {
            html += sanitizeInlineNode(ch);
        });
        return html.replace(/(<br>\s*)+$/i, '').trim();
    }

    function createParagraphBlock(content, isHtml, fontCss) {
        const p = document.createElement('p');
        p.className = 'nx-p-block';
        p.contentEditable = 'true';
        p.setAttribute('spellcheck', 'true');
        if (fontCss && safeFontCss(fontCss)) {
            p.style.fontFamily = safeFontCss(fontCss);
        }
        if (content) {
            if (isHtml) {
                const tmp = document.createElement('div');
                tmp.innerHTML = content;
                p.innerHTML = serializeParagraphInner(tmp);
            } else {
                p.textContent = content;
            }
        }

        p.addEventListener('focus', function() {
            activeParagraph = p;
            refreshPlaceholders();
            positionPlusAt(p);
            updateFormatState();
        });
        p.addEventListener('click', function() {
            activeParagraph = p;
            positionPlusAt(p);
            captureSelection();
            updateFormatState();
        });
        p.addEventListener('keyup', function() {
            captureSelection();
            updateFormatState();
        });
        p.addEventListener('input', function() {
            refreshPlaceholders();
            positionPlusAt(p);
            syncAndCount();
            scheduleAutoSave();
        });
        p.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && !e.altKey) {
                const k = e.key.toLowerCase();
                if (k === 'b' || k === 'i') {
                    setTimeout(function() {
                        captureSelection();
                        updateFormatState();
                        syncAndCount();
                        scheduleAutoSave();
                    }, 0);
                    return;
                }
            }
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                const sel = window.getSelection();
                let afterHtml = '';
                if (sel && sel.rangeCount > 0) {
                    const range = sel.getRangeAt(0);
                    const postRange = range.cloneRange();
                    postRange.selectNodeContents(p);
                    postRange.setStart(range.endContainer, range.endOffset);
                    const afterFrag = postRange.extractContents();
                    const holder = document.createElement('div');
                    holder.appendChild(afterFrag);
                    afterHtml = serializeParagraphInner(holder);
                }
                const inheritedFont = p.style && p.style.fontFamily ? p.style.fontFamily : '';
                const nextP = createParagraphBlock(afterHtml, true, inheritedFont);
                p.after(nextP);
                nextP.focus();
                try {
                    const r = document.createRange();
                    r.setStart(nextP, 0);
                    r.collapse(true);
                    const s = window.getSelection();
                    s.removeAllRanges();
                    s.addRange(r);
                } catch (err) {}
                refreshPlaceholders();
                positionPlusAt(nextP);
                syncAndCount();
                scheduleAutoSave();
            } else if (e.key === 'Backspace') {
                const sel = window.getSelection();
                let atStart = false;
                if (sel && sel.isCollapsed && sel.rangeCount > 0) {
                    const r = sel.getRangeAt(0);
                    const pre = r.cloneRange();
                    pre.selectNodeContents(p);
                    pre.setEnd(r.startContainer, r.startOffset);
                    atStart = pre.toString().length === 0;
                }
                const textNow = (p.textContent || '').replace(/\u00a0/g, '');
                if (atStart && p.previousElementSibling) {
                    const prev = p.previousElementSibling;
                    if (prev.classList.contains('nx-p-block')) {
                        e.preventDefault();
                        const marker = document.createTextNode('');
                        prev.appendChild(marker);
                        while (p.firstChild) {
                            prev.appendChild(p.firstChild);
                        }
                        p.remove();
                        prev.focus();
                        try {
                            const r = document.createRange();
                            r.setStart(marker, 0);
                            r.collapse(true);
                            const s = window.getSelection();
                            s.removeAllRanges();
                            s.addRange(r);
                        } catch (err) {}
                        refreshPlaceholders();
                        positionPlusAt(prev);
                        syncAndCount();
                        scheduleAutoSave();
                    } else if (prev.classList.contains('nx-img-block') && textNow.trim() === '' && storyBlocks.querySelectorAll('.nx-p-block').length > 1) {
                        e.preventDefault();
                        const prevP = prev.previousElementSibling;
                        p.remove();
                        if (prevP && prevP.classList.contains('nx-p-block')) {
                            focusCaretAtEnd(prevP);
                            positionPlusAt(prevP);
                        }
                        syncAndCount();
                        scheduleAutoSave();
                    }
                }
            }
        });
        p.addEventListener('paste', function(e) {
            const clip = (e.clipboardData || window.clipboardData);
            if (!clip) return;
            const plain = clip.getData('text/plain');
            if (!plain) return;
            e.preventDefault();
            const lines = plain.replace(/\r\n/g, '\n').split(/\n+/).map(s => s.trim()).filter(Boolean);
            if (!lines.length) return;
            document.execCommand('insertText', false, lines[0]);
            let cursor = p;
            for (let i = 1; i < lines.length; i++) {
                const np = createParagraphBlock(lines[i]);
                cursor.after(np);
                cursor = np;
            }
            focusCaretAtEnd(cursor);
            refreshPlaceholders();
            positionPlusAt(cursor);
            syncAndCount();
            scheduleAutoSave();
        });

        bindDropTarget(p);
        return p;
    }

    function createImageBlock(src, captionText) {
        const fig = document.createElement('figure');
        fig.className = 'nx-img-block';
        fig.setAttribute('draggable', 'true');
        fig.dataset.src = src;

        fig.innerHTML =
            '<div class="nx-img-toolbar" contenteditable="false">' +
                '<span class="nx-img-drag-handle" title="Drag anywhere in the story to reposition">' +
                    '<svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg>' +
                    '<span class="nx-img-drag-label">Drag to move</span>' +
                '</span>' +
                '<div class="nx-img-tools">' +
                    '<button type="button" class="nx-img-tool-btn" data-move="up" title="Move image up" aria-label="Move image up">' +
                        '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg>' +
                    '</button>' +
                    '<button type="button" class="nx-img-tool-btn" data-move="down" title="Move image down" aria-label="Move image down">' +
                        '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>' +
                    '</button>' +
                    '<button type="button" class="nx-img-tool-btn danger" data-remove="1" title="Remove image" aria-label="Remove image">' +
                        '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>' +
                    '</button>' +
                '</div>' +
            '</div>' +
            '<div class="nx-img-frame"><img src="' + escapeHtml(src) + '" alt="Story image"></div>' +
            '<figcaption class="nx-img-caption" contenteditable="true" data-placeholder="Add an image caption (optional)...">' + escapeHtml(captionText || '') + '</figcaption>';

        const caption = fig.querySelector('.nx-img-caption');
        caption.addEventListener('input', function() {
            syncAndCount();
            scheduleAutoSave();
        });
        caption.addEventListener('mousedown', function() {
            fig.setAttribute('draggable', 'false');
        });
        caption.addEventListener('blur', function() {
            fig.setAttribute('draggable', 'true');
        });

        fig.querySelector('[data-move="up"]').addEventListener('click', function() {
            const prev = fig.previousElementSibling;
            if (prev) {
                prev.before(fig);
                ensureTrailingParagraph();
                syncAndCount();
                scheduleAutoSave();
                positionPlusAt(activeParagraph);
            }
        });
        fig.querySelector('[data-move="down"]').addEventListener('click', function() {
            const next = fig.nextElementSibling;
            if (next) {
                next.after(fig);
                ensureTrailingParagraph();
                syncAndCount();
                scheduleAutoSave();
                positionPlusAt(activeParagraph);
            }
        });
        fig.querySelector('[data-remove="1"]').addEventListener('click', function() {
            const fallback = fig.previousElementSibling || fig.nextElementSibling;
            fig.remove();
            ensureTrailingParagraph();
            refreshPlaceholders();
            positionPlusAt(fallback && fallback.classList.contains('nx-p-block') ? fallback : storyBlocks.querySelector('.nx-p-block'));
            syncAndCount();
            scheduleAutoSave();
        });

        // HTML5 Drag & Drop to ANY position
        fig.addEventListener('dragstart', function(e) {
            if (document.activeElement === caption) {
                e.preventDefault();
                return;
            }
            draggedBlock = fig;
            fig.classList.add('is-dragging');
            e.dataTransfer.effectAllowed = 'move';
            try { e.dataTransfer.setData('text/plain', 'nx-img-block'); } catch (err) {}
        });
        fig.addEventListener('dragend', function() {
            fig.classList.remove('is-dragging');
            clearDropIndicators();
            draggedBlock = null;
            ensureTrailingParagraph();
            positionPlusAt(activeParagraph);
        });

        bindDropTarget(fig);
        return fig;
    }

    function clearDropIndicators() {
        storyBlocks.querySelectorAll('.nx-drop-before, .nx-drop-after').forEach(function(el) {
            el.classList.remove('nx-drop-before', 'nx-drop-after');
        });
    }

    function bindDropTarget(el) {
        el.addEventListener('dragover', function(e) {
            if (!draggedBlock || draggedBlock === el) return;
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            clearDropIndicators();
            const rect = el.getBoundingClientRect();
            const isTopHalf = (e.clientY - rect.top) < (rect.height / 2);
            el.classList.add(isTopHalf ? 'nx-drop-before' : 'nx-drop-after');
        });
        el.addEventListener('dragleave', function() {
            el.classList.remove('nx-drop-before', 'nx-drop-after');
        });
        el.addEventListener('drop', function(e) {
            if (!draggedBlock || draggedBlock === el) return;
            e.preventDefault();
            const insertBefore = el.classList.contains('nx-drop-before');
            clearDropIndicators();
            if (insertBefore) {
                el.before(draggedBlock);
            } else {
                el.after(draggedBlock);
            }
            ensureTrailingParagraph();
            refreshPlaceholders();
            syncAndCount();
            scheduleAutoSave();
            positionPlusAt(activeParagraph);
        });
    }

    // -------------------------------------------------------------------------
    // Inline Image Upload from Left "+" Popover
    // -------------------------------------------------------------------------
    inlineImgInput.addEventListener('change', function() {
        const file = this.files && this.files[0];
        if (!file) return;

        const targetP = activeParagraph && storyBlocks.contains(activeParagraph)
            ? activeParagraph
            : (storyBlocks.querySelector('.nx-p-block') || storyBlocks.lastElementChild);

        const loader = document.createElement('div');
        loader.className = 'nx-img-uploading';
        loader.innerHTML = '<span class="nx-save-spinner"></span><span>Uploading image...</span>';

        if (targetP) {
            targetP.after(loader);
        } else {
            storyBlocks.appendChild(loader);
        }

        const fd = new FormData();
        fd.append('_token', csrfToken);
        fd.append('image', file);

        fetch(uploadInlineUrl, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: fd
        })
        .then(function(res) {
            if (!res.ok) throw new Error('Upload failed');
            return res.json();
        })
        .then(function(data) {
            if (!data || !data.url) throw new Error('Invalid response');
            const fig = createImageBlock(data.url, '');
            loader.replaceWith(fig);
            ensureTrailingParagraph();
            const nextP = fig.nextElementSibling;
            if (nextP && nextP.classList.contains('nx-p-block')) {
                activeParagraph = nextP;
                positionPlusAt(nextP);
            }
            refreshPlaceholders();
            syncAndCount();
            performSave();
        })
        .catch(function(err) {
            console.error('Inline image upload error:', err);
            loader.remove();
            saveStatusLabel.innerHTML = '<span style="color:#DC2626">Image upload failed</span>';
        });
    });

    // -------------------------------------------------------------------------
    // Load Initial Content & Serialize Clean HTML
    // -------------------------------------------------------------------------
    function loadInitialBlocks(raw) {
        storyBlocks.innerHTML = '';
        const trimmed = (raw || '').trim();
        if (!trimmed) {
            const p = createParagraphBlock('');
            storyBlocks.appendChild(p);
            activeParagraph = p;
            refreshPlaceholders();
            return;
        }

        if (/<(p|figure|div|img|h[1-6]|blockquote)\b/i.test(trimmed)) {
            const tmp = document.createElement('div');
            tmp.innerHTML = trimmed;
            Array.from(tmp.childNodes).forEach(function(node) {
                if (node.nodeType === 1) {
                    const tag = node.tagName.toLowerCase();
                    if (tag === 'figure') {
                        const img = node.querySelector('img');
                        const cap = node.querySelector('figcaption');
                        if (img && img.getAttribute('src')) {
                            storyBlocks.appendChild(createImageBlock(img.getAttribute('src'), cap ? cap.textContent.trim() : ''));
                        }
                    } else if (tag === 'img' && node.getAttribute('src')) {
                        storyBlocks.appendChild(createImageBlock(node.getAttribute('src'), node.getAttribute('alt') || ''));
                    } else {
                        const imgs = Array.from(node.querySelectorAll('img'));
                        imgs.forEach(function(im) { im.remove(); });
                        const txt = (node.textContent || '').trim();
                        const pFont = node.style && node.style.fontFamily ? safeFontCss(node.style.fontFamily) : '';
                        if (txt) {
                            storyBlocks.appendChild(createParagraphBlock(node.innerHTML, true, pFont));
                        }
                        imgs.forEach(function(im) {
                            if (im.getAttribute('src')) {
                                storyBlocks.appendChild(createImageBlock(im.getAttribute('src'), ''));
                            }
                        });
                    }
                } else if (node.nodeType === 3 && node.textContent.trim()) {
                    storyBlocks.appendChild(createParagraphBlock(node.textContent.trim()));
                }
            });
        } else {
            const chunks = trimmed.replace(/\r\n/g, '\n').split(/\n\s*\n|\n/);
            chunks.forEach(function(line) {
                storyBlocks.appendChild(createParagraphBlock(line));
            });
        }

        if (!storyBlocks.children.length) {
            storyBlocks.appendChild(createParagraphBlock(''));
        }
        ensureTrailingParagraph();
        activeParagraph = storyBlocks.querySelector('.nx-p-block');
        refreshPlaceholders();
    }

    function serializeBlocks() {
        const parts = [];
        Array.from(storyBlocks.children).forEach(function(el) {
            if (el.classList.contains('nx-p-block')) {
                const text = (el.textContent || '').replace(/\u00a0/g, ' ').trim();
                if (text !== '') {
                    const innerHtml = serializeParagraphInner(el);
                    const pFont = el.style && el.style.fontFamily ? safeFontCss(el.style.fontFamily) : '';
                    const styleAttr = pFont ? (' style="font-family:' + escapeHtml(pFont) + '"') : '';
                    parts.push('<p' + styleAttr + '>' + innerHtml + '</p>');
                }
            } else if (el.classList.contains('nx-img-block')) {
                const src = el.dataset.src || '';
                if (!src) return;
                const capEl = el.querySelector('.nx-img-caption');
                const cap = capEl ? (capEl.textContent || '').trim() : '';
                parts.push(
                    '<figure class="nx-story-img-block">' +
                        '<img src="' + escapeHtml(src) + '" alt="' + escapeHtml(cap || 'Story image') + '">' +
                        (cap ? '<figcaption>' + escapeHtml(cap) + '</figcaption>' : '') +
                    '</figure>'
                );
            }
        });
        return parts.join('\n');
    }

    function syncAndCount() {
        const html = serializeBlocks();
        bodyEditor.value = html;
        let plainText = '';
        storyBlocks.querySelectorAll('.nx-p-block').forEach(function(p) {
            plainText += ' ' + (p.textContent || '');
        });
        const trimmed = plainText.trim();
        const words = trimmed ? trimmed.split(/\s+/).filter(Boolean).length : 0;
        wordCountLabel.textContent = words + ' Words';
        return words;
    }

    loadInitialBlocks(bodyEditor.value);
    syncAndCount();
    requestAnimationFrame(function() { positionPlusAt(activeParagraph); });
    window.addEventListener('resize', function() { positionPlusAt(activeParagraph); });

    titleInput.addEventListener('input', scheduleAutoSave);

    // -------------------------------------------------------------------------
    // Auto-save Debouncing & Manual Save
    // -------------------------------------------------------------------------
    function scheduleAutoSave() {
        saveStatusLabel.innerHTML = '<span style="color:#D97706">Unsaved changes</span>';
        if (autoSaveTimer) clearTimeout(autoSaveTimer);
        autoSaveTimer = setTimeout(function() { performSave(); }, 3000);
    }

    // Chapter Cover Photo Handling
    btnTriggerPhoto.addEventListener('click', function() { photoInput.click(); });
    photoInput.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            pendingPhotoFile = this.files[0];
            const reader = new FileReader();
            reader.onload = function(e) {
                photoPreviewImg.src = e.target.result;
                photoPreviewBox.style.display = 'block';
                photoTriggerBox.style.display = 'none';
                performSave();
            };
            reader.readAsDataURL(pendingPhotoFile);
        }
    });
    btnRemovePhoto.addEventListener('click', function() {
        pendingPhotoFile = null;
        photoInput.value = '';
        photoPreviewBox.style.display = 'none';
        photoTriggerBox.style.display = 'block';
        performSave();
    });

    function performSave(callback, fromButton) {
        if (isSaving) return;
        isSaving = true;
        saveStatusLabel.innerHTML = '<span class="nx-save-spinner"></span> Saving...';
        if (fromButton) {
            btnManualSave.classList.add('is-loading');
            btnManualSave.disabled = true;
        }

        const serialized = serializeBlocks();
        bodyEditor.value = serialized;

        const formData = new FormData();
        formData.append('_token', csrfToken);
        formData.append('title', titleInput.value.trim() || 'Untitled Part');
        formData.append('description', serialized);
        if (pendingPhotoFile) {
            formData.append('photo', pendingPhotoFile);
        }

        fetch(saveUrl, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            isSaving = false;
            pendingPhotoFile = null;
            btnManualSave.classList.remove('is-loading');
            btnManualSave.disabled = false;
            saveStatusLabel.innerHTML = '<span style="color:#16A34A">Saved</span>';
            saveBtnText.textContent = 'Save';
            if (data.words !== undefined) {
                wordCountLabel.textContent = data.words + ' Words';
            }
            if (callback) callback();
        })
        .catch(err => {
            console.error('Save error:', err);
            isSaving = false;
            btnManualSave.classList.remove('is-loading');
            btnManualSave.disabled = false;
            saveStatusLabel.innerHTML = '<span style="color:#DC2626">Save error</span>';
            saveBtnText.textContent = 'Retry';
        });
    }

    btnManualSave.addEventListener('click', function() {
        if (autoSaveTimer) clearTimeout(autoSaveTimer);
        performSave(null, true);
    });

    // Publish Modal Handling
    btnOpenPublishModal.addEventListener('click', function() {
        pubHiddenTitle.value = titleInput.value.trim() || 'Untitled Part';
        pubHiddenBody.value = serializeBlocks();
        publishModal.classList.add('active');
    });
    btnClosePublishModal.addEventListener('click', function() {
        publishModal.classList.remove('active');
    });
    btnCancelPublish.addEventListener('click', function() {
        publishModal.classList.remove('active');
    });
    formPublishChapter.addEventListener('submit', function() {
        pubHiddenTitle.value = titleInput.value.trim() || 'Untitled Part';
        pubHiddenBody.value = serializeBlocks();
        btnConfirmPublish.classList.add('is-loading');
        btnConfirmPublish.disabled = true;
    });
})();
</script>
</body>
</html>
