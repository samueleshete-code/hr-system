    </div><!-- /.main-content -->
    <style>
        .wb-app-footer {
            margin-top: auto;
            padding: 14px 24px;
            border-top: 1px solid var(--wb-border, #e5dec9);
            background-color: #ffffff;
            color: var(--muted, #6b5744);
            font-size: 0.85rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 8px 12px;
            text-align: center;
        }
        .wb-app-footer strong {
            color: var(--wb-accent, #5D4037);
            font-weight: 600;
        }
        .wb-app-footer .wb-telegram-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #0088cc;
            font-weight: 600;
            text-decoration: none;
            padding: 2px 10px;
            border-radius: 20px;
            background: rgba(0, 136, 204, 0.08);
            border: 1px solid rgba(0, 136, 204, 0.22);
            transition: background 0.18s ease, transform 0.18s ease;
        }
        .wb-app-footer .wb-telegram-link:hover {
            background: rgba(0, 136, 204, 0.16);
            text-decoration: none;
            transform: translateY(-1px);
        }
        html[data-theme="dark"] .wb-app-footer {
            background-color: #1b1e24 !important;
            border-top-color: #2e333d !important;
            color: #a4acb9 !important;
        }
        html[data-theme="dark"] .wb-app-footer strong {
            color: #e6c98e !important;
        }
        html[data-theme="dark"] .wb-app-footer .wb-telegram-link {
            color: #5bc0f8;
            background: rgba(91, 192, 248, 0.12);
            border-color: rgba(91, 192, 248, 0.28);
        }
        @media print {
            .wb-app-footer { display: none !important; }
        }
    </style>
    <footer class="wb-app-footer no-print d-print-none">
        <span>developed by <strong>መረጃ እና የውስጥ ግንኙነት አግልግሎት ክፍል</strong></span>
        <a href="https://t.me/ema26kiya" target="_blank" rel="noopener noreferrer" class="wb-telegram-link" title="Telegram: @ema26kiya">
            <i class="bi bi-telegram"></i> @ema26kiya
        </a>
    </footer>
</div><!-- /.main-wrapper -->
<script src="assets/js/ec-datepicker.js?v=1"></script>
</body>
</html>
