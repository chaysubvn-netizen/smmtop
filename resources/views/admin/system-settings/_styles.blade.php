<style>

    /* TinyMCE Styles */
    .tox-tinymce {
        z-index: 1050 !important;
    }

    .tox-menu {
        z-index: 1060 !important;
    }

    .tox-dialog {
        z-index: 1062 !important;
    }

    .tox-dialog__backdrop {
        z-index: 1061 !important;
    }



    /* Improved Tab Navigation */
    .nav-pills .nav-link {
        transition: all 0.3s ease;
        border-radius: 8px;
        margin: 0 4px;
        padding: 0.75rem 1.25rem;
    }

    .nav-pills .nav-link:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        background-color: #f8f9fa;
    }

    .nav-pills .nav-link.active {
        font-weight: 600;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
        background: linear-gradient(135deg, #4680ff 0%, #3570e5 100%);
    }

    /* Card improvements */
    .card {
        border-radius: 12px !important;
        border: 1px solid #e9ecef;
        transition: all 0.3s ease;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    }

    .card:hover {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    }

    .card-header {
        border-radius: 12px 12px 0 0 !important;
        background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
        border-bottom: 2px solid #e9ecef;
        padding: 1.25rem 1.5rem;
    }

    .card-body {
        padding: 1.5rem;
    }

    /* Settings Section Improvements */
    .settings-section {
        margin-bottom: 2rem;
        padding: 1.5rem;
        background: #f8f9fa;
        border-radius: 8px;
        border-left: 4px solid #4680ff;
    }

    .settings-section h6 {
        color: #1c252e;
        font-weight: 600;
        margin-bottom: 1rem;
    }

    /* Form improvements */
    .form-label {
        font-weight: 600;
        color: #1c252e;
        margin-bottom: 0.5rem;
    }

    .form-control:focus {
        border-color: #4680ff;
        box-shadow: 0 0 0 0.2rem rgba(70, 128, 255, 0.15);
    }

    /* Tab content improvements */
    .tab-content {
        padding-top: 1.5rem;
    }

    .tab-pane {
        animation: fadeIn 0.3s ease-in;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Preview container styles */
    .preview-container {
        min-height: 450px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .preview-wrapper {
        background: #000;
    }

    #auth-preview-iframe {
        background: #fff;
        transition: opacity 0.3s ease;
    }

    #auth-preview-iframe[style*="display: none"] {
        opacity: 0;
    }

    #auth-preview-iframe:not([style*="display: none"]) {
        opacity: 1;
    }

    @media (min-width: 992px) {
        .preview-container {
            min-height: 700px;
        }

        .preview-wrapper {
            padding-bottom: 62.5% !important;
        }
    }

    @media (min-width: 768px) and (max-width: 991px) {
        .preview-container {
            min-height: 600px;
        }

        .preview-wrapper {
            padding-bottom: 56.25% !important;
        }
    }

    @media (max-width: 767px) {
        .preview-container {
            min-height: 500px;
        }

        .preview-wrapper {
            padding-bottom: 120% !important;
        }

        #auth-preview-iframe {
            transform: scale(0.6);
            width: 166.67% !important;
            height: 166.67% !important;
        }
    }

    @media (max-width: 575px) {
        .preview-container {
            min-height: 450px;
        }

        .preview-wrapper {
            padding-bottom: 140% !important;
        }

        #auth-preview-iframe {
            transform: scale(0.5);
            width: 200% !important;
            height: 200% !important;
        }
    }

    @media (max-width: 400px) {
        .preview-container {
            min-height: 400px;
        }

        .preview-wrapper {
            padding-bottom: 160% !important;
        }

        #auth-preview-iframe {
            transform: scale(0.45);
            width: 222.22% !important;
            height: 222.22% !important;
        }
    }

    /* Responsive tabs */
    @media (max-width: 768px) {
        .nav-pills {
            flex-wrap: wrap;
        }

        .nav-pills .nav-link {
            font-size: 0.875rem;
            padding: 0.5rem 0.75rem;
        }
    }

    /* Landing Preview Card Styles */
    .landing-preview-card {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        border: 2px solid #e9ecef !important;
    }

    .landing-preview-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1) !important;
        border-color: #4680ff !important;
    }

    .landing-preview-card.border-primary {
        border-color: #4680ff !important;
        background-color: rgba(70, 128, 255, 0.02);
    }

    .avtar.avtar-lg {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 1rem;
    }

    .btn-light-primary {
        background: rgba(70, 128, 255, 0.1);
        color: #4680ff;
    }

    .btn-light-success {
        background: rgba(40, 199, 111, 0.1);
        color: #28c76f;
    }
</style>