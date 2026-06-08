# V3 Flow Orchestration Payload Examples

This document provides ready-to-use payload templates for:
- `POST /api/v1/flows/orchestrations/run`
- Generic multi-step orchestration (not Zabbix-specific)
- Context templating across steps (`{{input.*}}`, `{{steps.<key>.*}}`, `{{item.*}}`)

## Request Contract

```json
{
  "flow_key": "string",
  "ttl_minutes": 30,
  "input": {},
  "steps": [
    {
      "key": "step_key",
      "api_definition_id": "uuid",
      "parameters": {},
      "foreach": "steps.prev_step.rows",
      "item_var": "item",
      "item_ref_path": "id",
      "allow_inactive": false
    }
  ]
}
```

Notes:
- `steps` must contain at least one step.
- `foreach`, `item_var`, and `item_ref_path` are optional and only needed for fan-out iteration.
- `parameters` supports templates from the runtime context.

## Example 1: Source A -> Service B -> Transform C

Use this when Step A fetches source records, Step B enriches each record, and Step C performs final transform/aggregation.

```json
{
  "flow_key": "source-a-service-b-transform-c",
  "ttl_minutes": 45,
  "input": {
    "date_from": "2026-01-01",
    "date_to": "2026-01-31",
    "transform_profile": "strict",
    "limit": 100
  },
  "steps": [
    {
      "key": "source_a",
      "api_definition_id": "REPLACE_API_DEF_ID_SOURCE_A",
      "parameters": {
        "from": "{{input.date_from}}",
        "to": "{{input.date_to}}",
        "limit": "{{input.limit}}"
      }
    },
    {
      "key": "service_b",
      "api_definition_id": "REPLACE_API_DEF_ID_SERVICE_B",
      "foreach": "steps.source_a.rows",
      "item_var": "row",
      "item_ref_path": "id",
      "parameters": {
        "asset_id": "{{row.asset_id}}",
        "host": "{{row.host}}",
        "from": "{{input.date_from}}",
        "to": "{{input.date_to}}"
      }
    },
    {
      "key": "transform_c",
      "api_definition_id": "REPLACE_API_DEF_ID_TRANSFORM_C",
      "parameters": {
        "profile": "{{input.transform_profile}}",
        "records": "{{steps.service_b.rows}}"
      }
    }
  ]
}
```

## Example 2: Single Step Health Check

```json
{
  "flow_key": "single-health-check",
  "ttl_minutes": 15,
  "input": {
    "env": "prod"
  },
  "steps": [
    {
      "key": "health",
      "api_definition_id": "REPLACE_API_DEF_ID_HEALTH",
      "parameters": {
        "environment": "{{input.env}}"
      }
    }
  ]
}
```

## Example 3: Fan-out Detail Fetch

Step 1 gets a list, Step 2 calls details endpoint for each row.

```json
{
  "flow_key": "asset-detail-fanout",
  "ttl_minutes": 30,
  "input": {
    "status": "open"
  },
  "steps": [
    {
      "key": "asset_list",
      "api_definition_id": "REPLACE_API_DEF_ID_LIST",
      "parameters": {
        "status": "{{input.status}}"
      }
    },
    {
      "key": "asset_detail",
      "api_definition_id": "REPLACE_API_DEF_ID_DETAIL",
      "foreach": "steps.asset_list.rows",
      "item_var": "asset",
      "item_ref_path": "id",
      "parameters": {
        "asset_id": "{{asset.id}}"
      }
    }
  ]
}
```

## Step Context Reference

The orchestration context supports:
- `input.*` from root payload input
- `steps.<step_key>.rows` normalized rows from earlier steps
- `steps.<step_key>.body` raw body from earlier steps
- `item.*` current foreach item
- `index` current foreach index

Examples:
- `{{input.date_from}}`
- `{{steps.source_a.rows}}`
- `{{steps.source_a.rows.0.id}}`
- `{{item.host}}`
- `{{index}}`

## Run Lifecycle APIs

After calling `POST /flows/orchestrations/run`, use:
- `GET /api/v1/flows/runs/{runId}` for run status/summary
- `GET /api/v1/flows/runs/{runId}/temp?key={stepKey}` for snapshots
- `DELETE /api/v1/flows/runs/{runId}` to cleanup a run

## Validation Checklist

Before using in production:
- Ensure each `api_definition_id` exists and belongs to the same tenant.
- Ensure each `key` is unique in the flow.
- Validate all `parameters` JSON is valid object JSON.
- For foreach steps, ensure the `foreach` path points to an array.
- Keep `ttl_minutes` within 5-240.
