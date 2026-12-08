/**
 * RideNow — Interactive Pune Map Renderer (HTML5 Canvas)
 * Clean commercial light-map aesthetic with real Pune coordinates,
 * nearby driver cab markers, pickup/drop pins, and route path.
 */
class PuneMap {
    constructor(canvasId) {
        this.canvas = document.getElementById(canvasId);
        if (!this.canvas) return;
        this.ctx = this.canvas.getContext('2d');
        this.locations = [];
        this.drivers = [];
        this.pickup = null;
        this.drop = null;

        this.bounds = {
            minLat: 18.435,
            maxLat: 18.612,
            minLng: 73.715,
            maxLng: 73.955
        };

        this.handleResize = this.handleResize.bind(this);
        window.addEventListener('resize', this.handleResize);
        this.handleResize();
    }

    setData({ locations, drivers, pickup, drop }) {
        if (locations !== undefined) this.locations = locations;
        if (drivers !== undefined) this.drivers = drivers;
        if (pickup !== undefined) this.pickup = pickup;
        if (drop !== undefined) this.drop = drop;
        this.render();
    }

    handleResize() {
        if (!this.canvas) return;
        const parent = this.canvas.parentElement;
        const width = parent ? parent.clientWidth : 600;
        const height = parent ? parent.clientHeight : 400;
        const dpr = window.devicePixelRatio || 1;
        this.canvas.width = Math.max(1, Math.floor(width * dpr));
        this.canvas.height = Math.max(1, Math.floor(height * dpr));
        this.width = width;
        this.height = height;
        this.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        this.render();
    }

    project(lat, lng) {
        const padX = 36;
        const padY = 34;
        const usableW = Math.max(100, this.width - padX * 2);
        const usableH = Math.max(100, this.height - padY * 2);

        const xNorm = (lng - this.bounds.minLng) / (this.bounds.maxLng - this.bounds.minLng);
        const yNorm = (this.bounds.maxLat - lat) / (this.bounds.maxLat - this.bounds.minLat);

        return {
            x: padX + xNorm * usableW,
            y: padY + yNorm * usableH
        };
    }

    render() {
        if (!this.ctx || !this.width || !this.height) return;
        const ctx = this.ctx;
        const w = this.width;
        const h = this.height;

        // 1. Clean light map base
        ctx.fillStyle = '#F2F3F5';
        ctx.fillRect(0, 0, w, h);

        // 2. Subtle neighborhood blocks
        ctx.strokeStyle = '#E5E7EB';
        ctx.lineWidth = 1;
        for (let gx = 0; gx < w; gx += 64) {
            ctx.beginPath();
            ctx.moveTo(gx, 0);
            ctx.lineTo(gx, h);
            ctx.stroke();
        }
        for (let gy = 0; gy < h; gy += 64) {
            ctx.beginPath();
            ctx.moveTo(0, gy);
            ctx.lineTo(w, gy);
            ctx.stroke();
        }

        // 3. Mula-Mutha River curve
        const riverPoints = [
            this.project(18.565, 73.760),
            this.project(18.540, 73.810),
            this.project(18.523, 73.848),
            this.project(18.532, 73.882),
            this.project(18.545, 73.925),
            this.project(18.535, 73.950)
        ];
        ctx.beginPath();
        riverPoints.forEach((pt, idx) => {
            if (idx === 0) ctx.moveTo(pt.x, pt.y);
            else ctx.lineTo(pt.x, pt.y);
        });
        ctx.strokeStyle = '#DCE8F5';
        ctx.lineWidth = 14;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.stroke();

        // 4. Arterial road network connecting Pune hubs
        const roads = [
            [[18.5913, 73.7389], [18.5590, 73.7868], [18.5308, 73.8475], [18.5289, 73.8744], [18.5362, 73.8940], [18.5679, 73.9143], [18.5821, 73.9197]],
            [[18.5074, 73.8077], [18.5158, 73.8414], [18.5236, 73.8412], [18.5308, 73.8475]],
            [[18.5158, 73.8414], [18.5018, 73.8636], [18.4529, 73.8652]],
            [[18.5018, 73.8636], [18.5150, 73.9272], [18.5089, 73.9259]],
            [[18.5289, 73.8744], [18.5150, 73.9272]]
        ];

        ctx.strokeStyle = '#FFFFFF';
        ctx.lineWidth = 5;
        roads.forEach(path => {
            ctx.beginPath();
            path.forEach(([lat, lng], idx) => {
                const pt = this.project(lat, lng);
                if (idx === 0) ctx.moveTo(pt.x, pt.y);
                else ctx.lineTo(pt.x, pt.y);
            });
            ctx.stroke();
        });

        // 5. Location hub labels
        ctx.font = '500 10px Inter, sans-serif';
        ctx.textAlign = 'center';
        this.locations.forEach(loc => {
            const pt = this.project(loc.latitude, loc.longitude);
            ctx.fillStyle = '#9CA3AF';
            ctx.beginPath();
            ctx.arc(pt.x, pt.y, 2.5, 0, Math.PI * 2);
            ctx.fill();

            ctx.fillStyle = '#6B7280';
            ctx.fillText(loc.name, pt.x, pt.y + 13);
        });

        // 6. Selected route line (only when BOTH pickup & drop are selected)
        if (this.pickup && this.drop) {
            const pPt = this.project(this.pickup.latitude, this.pickup.longitude);
            const dPt = this.project(this.drop.latitude, this.drop.longitude);

            const midX = (pPt.x + dPt.x) / 2;
            const midY = (pPt.y + dPt.y) / 2 - 22;

            ctx.save();
            ctx.beginPath();
            ctx.moveTo(pPt.x, pPt.y);
            ctx.quadraticCurveTo(midX, midY, dPt.x, dPt.y);
            ctx.strokeStyle = 'rgba(0,0,0,0.12)';
            ctx.lineWidth = 8;
            ctx.stroke();

            ctx.beginPath();
            ctx.moveTo(pPt.x, pPt.y);
            ctx.quadraticCurveTo(midX, midY, dPt.x, dPt.y);
            ctx.strokeStyle = '#000000';
            ctx.lineWidth = 3.5;
            ctx.stroke();
            ctx.restore();
        }

        // 7. Available driver car icons
        this.drivers.forEach(drv => {
            const pt = this.project(drv.latitude, drv.longitude);
            this.drawCarIcon(pt.x, pt.y);
        });

        // 8. Pickup & Drop Pins
        if (this.pickup) {
            const pPt = this.project(this.pickup.latitude, this.pickup.longitude);
            this.drawPin(pPt.x, pPt.y, 'PICKUP', this.pickup.name, false);
        }
        if (this.drop) {
            const dPt = this.project(this.drop.latitude, this.drop.longitude);
            this.drawPin(dPt.x, dPt.y, 'DROP', this.drop.name, true);
        }
    }

    drawCarIcon(x, y) {
        const ctx = this.ctx;
        ctx.save();
        ctx.translate(x, y);

        // Soft shadow
        ctx.fillStyle = 'rgba(0,0,0,0.14)';
        ctx.beginPath();
        ctx.ellipse(0, 7, 10, 4, 0, 0, Math.PI * 2);
        ctx.fill();

        // Car body
        ctx.fillStyle = '#111111';
        ctx.strokeStyle = '#FFFFFF';
        ctx.lineWidth = 1.5;
        ctx.beginPath();
        ctx.roundRect(-9, -6, 18, 12, 4);
        ctx.fill();
        ctx.stroke();

        // Windshield
        ctx.fillStyle = '#E5E7EB';
        ctx.fillRect(-5, -4, 10, 4);

        // Green available indicator dot
        ctx.fillStyle = '#05944F';
        ctx.beginPath();
        ctx.arc(7, -5, 3, 0, Math.PI * 2);
        ctx.fill();

        ctx.restore();
    }

    drawPin(x, y, tag, label, isDrop) {
        const ctx = this.ctx;
        ctx.save();

        // Ripple halo
        ctx.fillStyle = isDrop ? 'rgba(0,0,0,0.10)' : 'rgba(5,148,79,0.16)';
        ctx.beginPath();
        ctx.arc(x, y, 16, 0, Math.PI * 2);
        ctx.fill();

        // Pin marker
        ctx.fillStyle = '#000000';
        ctx.strokeStyle = '#FFFFFF';
        ctx.lineWidth = 2.5;
        ctx.beginPath();
        if (isDrop) {
            ctx.rect(x - 7, y - 7, 14, 14);
        } else {
            ctx.arc(x, y, 7.5, 0, Math.PI * 2);
        }
        ctx.fill();
        ctx.stroke();

        // Label pill
        const shortLabel = label.length > 20 ? label.slice(0, 19) + '…' : label;
        const text = `${tag}: ${shortLabel}`;
        ctx.font = '600 11px Inter, sans-serif';
        const metrics = ctx.measureText(text);
        const boxW = metrics.width + 14;
        const boxH = 22;
        const bx = Math.min(Math.max(8, x - boxW / 2), this.width - boxW - 8);
        const by = Math.max(8, y - 34);

        ctx.fillStyle = '#000000';
        ctx.beginPath();
        ctx.roundRect(bx, by, boxW, boxH, 6);
        ctx.fill();

        ctx.fillStyle = '#FFFFFF';
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        ctx.fillText(text, bx + 7, by + boxH / 2 + 0.5);

        ctx.restore();
    }
}

window.PuneMap = PuneMap;
