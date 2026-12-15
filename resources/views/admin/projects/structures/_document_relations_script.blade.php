function drawDocumentStructureRelations(scope = document) {
    scope.querySelectorAll('.document-structure-chart').forEach(chart => {
        const svg = chart.querySelector('.document-structure-chart__relations');
        if (!svg) return;
        const chartRect = chart.getBoundingClientRect();
        svg.setAttribute('viewBox', `0 0 ${chartRect.width} ${chartRect.height}`);
        svg.replaceChildren();
        const nodes = [...chart.querySelectorAll('[data-node-id]')];
        nodes.forEach(child => {
            const parentId = child.dataset.parentId;
            if (!parentId) return;
            const parent = nodes.find(node => node.dataset.nodeId === parentId);
            if (!parent) return;
            const parentRect = parent.getBoundingClientRect();
            const childRect = child.getBoundingClientRect();
            const startX = parentRect.left - chartRect.left + parentRect.width / 2;
            const startY = parentRect.bottom - chartRect.top;
            const endX = childRect.left - chartRect.left + childRect.width / 2;
            const endY = childRect.top - chartRect.top;
            const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            const clearance = Math.max(6, chartRect.width / 65);
            let d;
            if (endY > startY + clearance * 2) {
                const midY = startY + (endY - startY) / 2;
                d = `M ${startX} ${startY} L ${startX} ${midY} L ${endX} ${midY} L ${endX} ${endY}`;
            } else {
                const direction = endX >= startX ? 1 : -1;
                const sideX = Math.max(4, Math.min(chartRect.width - 4, startX + direction * Math.max(clearance * 2, Math.abs(endX - startX) / 2)));
                d = `M ${startX} ${startY} L ${startX} ${startY + clearance} L ${sideX} ${startY + clearance} L ${sideX} ${endY - clearance} L ${endX} ${endY - clearance} L ${endX} ${endY}`;
            }
            path.setAttribute('d', d);
            path.setAttribute('class', 'document-structure-chart__relation-line');
            svg.appendChild(path);
        });
    });
}
