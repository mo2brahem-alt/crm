import { use } from 'echarts/core';
import { BarChart, FunnelChart, LineChart, PieChart } from 'echarts/charts';
import {
    AriaComponent,
    GridComponent,
    LegendComponent,
    TooltipComponent,
} from 'echarts/components';
import { CanvasRenderer } from 'echarts/renderers';
import VChart from 'vue-echarts';

use([
    AriaComponent,
    GridComponent,
    LegendComponent,
    TooltipComponent,
    LineChart,
    BarChart,
    PieChart,
    FunnelChart,
    CanvasRenderer,
]);

export { VChart };
