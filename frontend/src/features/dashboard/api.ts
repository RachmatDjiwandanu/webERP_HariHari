import api, { type ApiResponse } from '../../lib/api'
import type { DashboardSummary, TrendPeriod } from './types'

export interface DashboardSummaryParams {
  start_date?: string
  end_date?: string
  trend_period?: TrendPeriod
}

function compactParams(
  input: Record<string, string | number | undefined | null>,
): Record<string, string | number> {
  const output: Record<string, string | number> = {}

  for (const [key, value] of Object.entries(input)) {
    if (value === undefined || value === null || value === '') continue
    output[key] = value
  }

  return output
}

export const dashboardApi = {
  summary: (params: DashboardSummaryParams = {}, signal?: AbortSignal) =>
    api.get<ApiResponse<DashboardSummary>>('/dashboard/summary', {
      params: compactParams({
        start_date: params.start_date,
        end_date: params.end_date,
        trend_period: params.trend_period,
      }),
      signal,
    }),
}
