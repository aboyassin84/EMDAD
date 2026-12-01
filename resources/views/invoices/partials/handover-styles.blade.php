<style>
    :root { --navy:#1a2140; --gold:#c9a227; --cream:#f4ead0; --ink:#1a2140; }
    .handover-sheet {
        width: 210mm;
        min-height: 297mm;
        margin: 12px auto;
        background: #fff;
        padding: 12mm 13mm 14mm;
        position: relative;
        box-shadow: 0 10px 30px rgba(0,0,0,.1);
        color: var(--ink);
        overflow: hidden;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .handover-sheet::before { content:""; position:absolute; inset:7mm; border:2px solid var(--navy); pointer-events:none; }
    .handover-sheet::after { content:""; position:absolute; inset:8.3mm; border:1px solid var(--gold); pointer-events:none; }
    .handover-sheet .ho-mark {
        position: absolute; inset: 0;
        display: flex; align-items: center; justify-content: center;
        opacity: .05; pointer-events: none;
    }
    .handover-sheet .ho-mark img { width: 340px; }
    .handover-sheet .head {
        display:flex; justify-content:space-between; align-items:center; gap:12px;
        background:#1a2140; color:#fff; border-radius:16px;
        padding:10px 14px; border-bottom:5px solid #c9a227; position:relative; z-index:1;
    }
    .handover-sheet .brand .en { color:#f0d39a; letter-spacing:6px; font-weight:800; font-size:11px; }
    .handover-sheet .brand h1 { margin:2px 0 0; font-size:22px; color:#fff; }
    .handover-sheet .brand .tag { color:#e6d7a8; font-weight:700; font-size:12px; margin-top:2px; }
    .handover-sheet .logo-box {
        width:108px; height:108px; background:#fff; border-radius:18px;
        display:flex; align-items:center; justify-content:center; padding:8px; flex-shrink:0;
    }
    .handover-sheet .logo-box img { max-width:100%; max-height:100%; object-fit:contain; }
    .handover-sheet .seal {
        margin:10px auto 8px; width:fit-content; background:#1a2140; color:#f0d39a;
        padding:5px 20px; border-radius:999px; font-weight:800; font-size:13px; position:relative; z-index:1;
    }
    .handover-sheet .meta {
        display:grid; grid-template-columns:repeat(3,1fr); gap:8px;
        margin:0 0 12px; position:relative; z-index:1;
    }
    .handover-sheet .meta div {
        background:#f4ead0; border:1px solid #e0cf9a; border-radius:12px;
        padding:8px 6px; text-align:center;
    }
    .handover-sheet .meta span { display:block; color:#7a6840; font-size:11px; font-weight:800; margin-bottom:3px; }
    .handover-sheet .meta strong { font-size:13px; color:#1a2140; word-break:break-word; }
    .handover-sheet .ho-body {
        position: relative; z-index: 1; line-height: 1.95; font-size: 13.5px; text-align: justify;
    }
    .handover-sheet .ho-body p { margin: 0 0 8px; }
    .handover-sheet .ho-body .party { font-weight: 800; margin: 10px 0; color:#1a2140; }
    .handover-sheet .ho-signs {
        display: flex; justify-content: space-between; gap: 24px;
        margin-top: 28px; position: relative; z-index: 1;
    }
    .handover-sheet .ho-sign { width: 46%; }
    .handover-sheet .ho-sign h4 { margin: 0 0 4px; font-size: 14px; font-weight: 800; }
    .handover-sheet .ho-sign .who { font-weight: 800; font-size: 13px; margin-bottom: 10px; color: #8a6d16; }
    .handover-sheet .ho-sign .fld { margin: 10px 0; font-size: 13px; }
    .handover-sheet .dots { border-bottom: 1px dotted #1a2140; display: inline-block; min-width: 70%; }
    .handover-sheet .ho-page {
        position: absolute; bottom: 11mm; left: 0; right: 0;
        text-align: center; font-size: 12px; font-weight: 800; z-index: 2; color:#5d5640;
    }
    .handover-sheet table.ho-items { width: 100%; border-collapse: collapse; position: relative; z-index: 1; margin-top: 8px; }
    .handover-sheet table.ho-items th, .handover-sheet table.ho-items td {
        border: 1px solid #d9cc9e; padding: 6px 6px; text-align: center; font-size: 12px;
    }
    .handover-sheet table.ho-items th { background: #1a2140; color: #f0d39a; font-weight: 800; }
    .handover-sheet table.ho-items td.item { text-align: right; padding-right: 8px; }
    .handover-sheet table.ho-items tr.cat td {
        background: #f4ead0; color: #1a2140; font-weight: 800; text-align: center;
    }
    .handover-sheet table.ho-items tbody tr:nth-child(even) td { background: #fbf6e8; }
    .handover-sheet table.ho-items tr.cat:nth-child(even) td { background: #f4ead0; }
    .handover-sheet .ho-box {
        width: 16px; height: 16px; border: 1.5px solid #1a2140; display: inline-block;
        vertical-align: middle; border-radius: 2px; background: #fff;
    }
    .handover-sheet .ho-recv {
        margin-top: 18px; position: relative; z-index: 1; font-size: 13px;
    }
    .handover-sheet .ho-recv .fld { margin: 8px 0; }
    .handover-sheet .ho-recv .dots { min-width: 55%; }
    @media print {
        .handover-sheet {
            margin: 0; width: 210mm; min-height: 297mm; box-shadow: none; padding: 11mm 12mm 14mm;
        }
        .handover-sheet .head, .handover-sheet .seal, .handover-sheet .meta div, .handover-sheet table.ho-items th {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
    }
</style>
